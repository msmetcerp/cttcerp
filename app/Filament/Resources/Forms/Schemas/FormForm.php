<?php

namespace App\Filament\Resources\Forms\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use DefStudio\SearchableInput\Forms\Components\SearchableInput;
use Illuminate\Support\Str;

class FormForm
{
    public static function getDatabaseTables(): array
    {
        $tables = [];
        $excludedTables = ['migrations', 'password_resets', 'password_reset_tokens', 'failed_jobs', 'personal_access_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'sessions'];
        
        try {
            $databaseName = \DB::getDatabaseName();
            $tableNames = \DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = ?", [$databaseName]);
            
            foreach ($tableNames as $table) {
                $tableName = $table->table_name;
                if (!in_array($tableName, $excludedTables) && !str_starts_with($tableName, 'telescope')) {
                    $tables[$tableName] = ucwords(str_replace('_', ' ', $tableName));
                }
            }
        } catch (\Exception $e) {
            // Fallback: get tables from models
            $modelsPath = app_path('Models');
            if (is_dir($modelsPath)) {
                foreach (glob($modelsPath . '/*.php') as $file) {
                    $className = 'App\\Models\\' . basename($file, '.php');
                    if (class_exists($className)) {
                        try {
                            $model = new $className;
                            $table = $model->getTable();
                            $tables[$table] = ucwords(str_replace('_', ' ', $table));
                        } catch (\Exception $e) {
                            continue;
                        }
                    }
                }
            }
        }
        
        return $tables;
    }
    
    public static function getTableColumns(?string $tableName): array
    {
        if (!$tableName) {
            return [];
        }
        
        $columns = [];
        
        try {
            $columnList = \DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = ? AND table_schema = ?", [$tableName, \DB::getDatabaseName()]);
            
            foreach ($columnList as $column) {
                $columnName = $column->column_name;
                $columns[$columnName] = ucwords(str_replace(['_', '-'], ' ', $columnName));
            }
        } catch (\Exception $e) {
            // Fallback: try to get from model
            $modelClass = self::getModelClassForTable($tableName);
            if ($modelClass && class_exists($modelClass)) {
                $model = new $modelClass;
                $fillable = $model->getFillable();
                foreach ($fillable as $column) {
                    $columns[$column] = ucwords(str_replace(['_', '-'], ' ', $column));
                }
            }
        }
        
        return $columns;
    }
    
    protected static function getModelClassForTable(string $tableName): ?string
    {
        $modelsPath = app_path('Models');
        if (!is_dir($modelsPath)) {
            return null;
        }
        
        foreach (glob($modelsPath . '/*.php') as $file) {
            $className = 'App\\Models\\' . basename($file, '.php');
            if (class_exists($className)) {
                try {
                    $model = new $className;
                    if ($model->getTable() === $tableName) {
                        return $className;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }
        
        return null;
    }
    
    public static function getTableData(string $tableName, string $displayColumn, ?string $valueColumn = null, string $sortOrder = 'default'): array
    {
        try {
            $query = \DB::table($tableName)->select($displayColumn);
            if ($valueColumn && $valueColumn !== $displayColumn) {
                $query->addSelect($valueColumn);
            }
            
            // Apply sorting
            if ($sortOrder === 'asc') {
                $query->orderBy($displayColumn, 'asc');
            } elseif ($sortOrder === 'desc') {
                $query->orderBy($displayColumn, 'desc');
            }
            
            $results = $query->get();
            $options = [];
            
            foreach ($results as $row) {
                $key = $valueColumn ? $row->{$valueColumn} : $row->{$displayColumn};
                $options[$key] = $row->{$displayColumn};
            }
            
            return $options;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Options from the source table plus user-added values from form_custom_options.
     *
     * @return array<string, string>
     */
    public static function getFieldOptions(
        string $tableName,
        string $displayColumn,
        ?string $valueColumn = null,
        string $sortOrder = 'default',
        ?int $formId = null,
        ?string $fieldKey = null
    ): array {
        $options = self::getTableData($tableName, $displayColumn, $valueColumn, $sortOrder);

        if ($formId && $fieldKey) {
            $custom = \App\Models\FormCustomOption::query()
                ->where('form_id', $formId)
                ->where('field_key', $fieldKey)
                ->orderBy('label')
                ->get(['value', 'label']);

            foreach ($custom as $row) {
                $options[$row->value] = $row->label;
            }
        }

        if ($sortOrder === 'asc') {
            asort($options, SORT_NATURAL | SORT_FLAG_CASE);
        } elseif ($sortOrder === 'desc') {
            arsort($options, SORT_NATURAL | SORT_FLAG_CASE);
        }

        return $options;
    }

    /**
     * Save a typed option into form_custom_options (not the source table).
     * Returns the value stored on the form submission.
     */
    public static function ensureCustomOption(
        \App\Models\Form $form,
        string $fieldKey,
        array $fieldData,
        string $newValue,
        ?int $centreId = null,
        ?int $userId = null
    ): string {
        $newValue = trim($newValue);
        $tableName = (string) ($fieldData['table_name'] ?? '');
        $displayColumn = (string) ($fieldData['column_name'] ?? '');
        $valueColumn = $fieldData['value_column'] ?? null;

        if ($newValue === '' || $tableName === '' || $displayColumn === '') {
            return $newValue;
        }

        // Already present in the source table — keep that value.
        $existingOptions = self::getTableData($tableName, $displayColumn, $valueColumn);
        foreach ($existingOptions as $key => $label) {
            if ((string) $key === $newValue || (string) $label === $newValue) {
                return (string) $key;
            }
        }

        $existingCustom = \App\Models\FormCustomOption::query()
            ->where('form_id', $form->id)
            ->where('field_key', $fieldKey)
            ->where(function ($query) use ($newValue) {
                $query->where('value', $newValue)->orWhere('label', $newValue);
            })
            ->first();

        if ($existingCustom) {
            if ($centreId && ! $existingCustom->centre_id) {
                $existingCustom->update(['centre_id' => $centreId]);
            }

            return $existingCustom->value;
        }

        $option = \App\Models\FormCustomOption::create([
            'form_id' => $form->id,
            'field_key' => $fieldKey,
            'source_table' => $tableName,
            'source_column' => $displayColumn,
            'value' => $newValue,
            'label' => $newValue,
            'centre_id' => $centreId,
            'user_id' => $userId,
        ]);

        return $option->value;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1) // Force entire form to ONE column
            ->components([
                Section::make()
                    ->schema([
                        // Purple Stripe Injection
                        View::make('filament.forms.components.purple-stripe')
                            ->viewData([
                                'html' => '<div style="height: 10px; background: #673ab7; margin: -24px -24px 20px -24px; border-radius: 8px 8px 0 0;"></div>'
                            ]),

                        TextInput::make('title')
                            ->placeholder('Untitled form')
                            ->hiddenLabel()
                            ->required()
                            ->extraInputAttributes([
                                'style' => 'font-size: 2.2rem; font-weight: 500; border: none; border-bottom: 2px solid transparent; background: transparent; padding: 0; box-shadow: none !important; margin-bottom: 10px;',
                                'onfocus' => 'this.style.borderBottom="2px solid #673ab7"',
                                'onblur' => 'this.style.borderBottom="2px solid transparent"'
                            ])
                            ->maxLength(255),
                        
                        Textarea::make('description')
                            ->placeholder('Form description')
                            ->hiddenLabel()
                            ->rows(1)
                            ->autosize()
                            ->extraInputAttributes([
                                'style' => 'font-size: 1rem; border: none; border-bottom: 1px solid transparent; background: transparent; padding: 0; box-shadow: none !important;',
                                'onfocus' => 'this.style.borderBottom="1px solid #ddd"',
                                'onblur' => 'this.style.borderBottom="1px solid transparent"'
                            ])
                            ->maxLength(1000),
                    ]),

                Section::make('Configuration')
                    ->description('Sharing and Status Settings')
                    ->collapsed()
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Accepting Responses')
                            ->default(true),
                        Toggle::make('requires_auth')
                            ->label('Requires Login')
                            ->helperText('Only logged-in users can view and submit this form.')
                            ->default(false),
                        TextInput::make('slug')
                            ->label('Public URL Slug')
                            ->prefix('/f/'),
                    ]),

                Section::make('Questions')
                    ->schema([
                        Builder::make('fields')
                            ->hiddenLabel()
                            ->blocks([
                                 Builder\Block::make('text_input')
                                    ->label('Short Answer')
                                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->placeholder('Enter your question here')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('placeholder')
                                                    ->label('Hint text (optional)'),
                                                Toggle::make('required')
                                                    ->label('Required field')
                                                    ->inline(false),
                                            ]),
                                    ]),
                                
                                Builder\Block::make('textarea')
                                    ->label('Paragraph')
                                    ->icon('heroicon-o-bars-3-bottom-left')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('placeholder'),
                                                Toggle::make('required')
                                                    ->label('Required field')
                                                    ->inline(false),
                                            ]),
                                    ]),

                                Builder\Block::make('multiple_choice')
                                    ->label('Multiple Choice')
                                    ->icon('heroicon-o-list-bullet')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Select::make('options_source')
                                            ->label('Options Source')
                                            ->options([
                                                'manual' => 'Manual Options',
                                                'database' => 'From Database Table',
                                            ])
                                            ->default('manual')
                                            ->live(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1)
                                            ->visible(fn ($get) => $get('options_source') === 'manual'),
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('table_name')
                                                    ->label('Database Table')
                                                    ->options(fn () => \App\Filament\Resources\Forms\Schemas\FormForm::getDatabaseTables())
                                                    ->searchable()
                                                    ->live()
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Select::make('column_name')
                                                    ->label('Column (for options)')
                                                    ->options(fn ($get) => \App\Filament\Resources\Forms\Schemas\FormForm::getTableColumns($get('table_name')))
                                                    ->searchable()
                                                    ->visible(fn ($get) => $get('options_source') === 'database' && $get('table_name')),
                                            ])
                                            ->visible(fn ($get) => $get('options_source') === 'database'),
                                        Toggle::make('required'),
                                    ]),

                                Builder\Block::make('checkboxes')
                                    ->label('Checkboxes')
                                    ->icon('heroicon-o-check-circle')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Select::make('options_source')
                                            ->label('Options Source')
                                            ->options([
                                                'manual' => 'Manual Options',
                                                'database' => 'From Database Table',
                                            ])
                                            ->default('manual')
                                            ->live(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1)
                                            ->visible(fn ($get) => $get('options_source') === 'manual'),
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('table_name')
                                                    ->label('Database Table')
                                                    ->options(fn () => \App\Filament\Resources\Forms\Schemas\FormForm::getDatabaseTables())
                                                    ->searchable()
                                                    ->live()
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Select::make('column_name')
                                                    ->label('Column (for options)')
                                                    ->options(fn ($get) => \App\Filament\Resources\Forms\Schemas\FormForm::getTableColumns($get('table_name')))
                                                    ->searchable()
                                                    ->visible(fn ($get) => $get('options_source') === 'database' && $get('table_name')),
                                            ])
                                            ->visible(fn ($get) => $get('options_source') === 'database'),
                                        Toggle::make('required'),
                                    ]),

                                Builder\Block::make('dropdown')
                                    ->label('Dropdown')
                                    ->icon('heroicon-o-chevron-down')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Select::make('options_source')
                                            ->label('Options Source')
                                            ->options([
                                                'manual' => 'Manual Options',
                                                'database' => 'From Database Table',
                                            ])
                                            ->default('manual')
                                            ->live(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1)
                                            ->visible(fn ($get) => $get('options_source') === 'manual'),
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('table_name')
                                                    ->label('Database Table')
                                                    ->options(fn () => \App\Filament\Resources\Forms\Schemas\FormForm::getDatabaseTables())
                                                    ->searchable()
                                                    ->live()
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Select::make('column_name')
                                                    ->label('Column (for options)')
                                                    ->options(fn ($get) => \App\Filament\Resources\Forms\Schemas\FormForm::getTableColumns($get('table_name')))
                                                    ->searchable()
                                                    ->visible(fn ($get) => $get('options_source') === 'database' && $get('table_name')),
                                            ])
                                            ->visible(fn ($get) => $get('options_source') === 'database'),
                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('enable_search')
                                                    ->label('Enable Search')
                                                    ->default(false)
                                                    ->helperText('Allow users to search options')
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Select::make('sort_order')
                                                    ->label('Sort Order')
                                                    ->options([
                                                        'default' => 'Default (Database Order)',
                                                        'asc' => 'Ascending (A-Z)',
                                                        'desc' => 'Descending (Z-A)',
                                                    ])
                                                    ->default('default')
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Toggle::make('allow_create_new')
                                                    ->label('Allow add new')
                                                    ->default(false)
                                                    ->helperText('Users can type a new option; it is saved in form_custom_options (not the source table)')
                                                    ->visible(fn ($get) => $get('options_source') === 'database'),
                                                Toggle::make('required'),
                                            ]),
                                    ]),

                                Builder\Block::make('database_dropdown')
                                    ->label('Dynamic Database Dropdown')
                                    ->icon('heroicon-o-circle-stack')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('table_name')
                                                    ->label('Database Table')
                                                    ->options(fn () => \App\Filament\Resources\Forms\Schemas\FormForm::getDatabaseTables())
                                                    ->searchable()
                                                    ->live()
                                                    ->required(),
                                                Select::make('column_name')
                                                    ->label('Display Column')
                                                    ->options(fn ($get) => \App\Filament\Resources\Forms\Schemas\FormForm::getTableColumns($get('table_name')))
                                                    ->searchable()
                                                    ->required()
                                                    ->visible(fn ($get) => $get('table_name')),
                                            ]),
                                        Select::make('value_column')
                                            ->label('Value Column (optional)')
                                            ->options(fn ($get) => \App\Filament\Resources\Forms\Schemas\FormForm::getTableColumns($get('table_name')))
                                            ->searchable()
                                            ->helperText('Leave empty to use display column as value')
                                            ->visible(fn ($get) => $get('table_name')),
                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('enable_search')
                                                    ->label('Enable Search')
                                                    ->default(false)
                                                    ->helperText('Allow users to search options'),
                                                Select::make('sort_order')
                                                    ->label('Sort Order')
                                                    ->options([
                                                        'default' => 'Default (Database Order)',
                                                        'asc' => 'Ascending (A-Z)',
                                                        'desc' => 'Descending (Z-A)',
                                                    ])
                                                    ->default('default'),
                                                Toggle::make('allow_create_new')
                                                    ->label('Allow add new')
                                                    ->default(false)
                                                    ->helperText('Users can type a new option; it is saved in form_custom_options (not the source table)'),
                                                Toggle::make('required'),
                                            ]),
                                    ]),

                                Builder\Block::make('searchable_select')
                                    ->label('Searchable Select')
                                    ->icon('heroicon-o-magnifying-glass')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                Select::make('table_name')
                                                    ->label('Database Table')
                                                    ->options(fn () => self::getDatabaseTables())
                                                    ->searchable()
                                                    ->live()
                                                    ->required(),
                                                Select::make('column_name')
                                                    ->label('Search/Display Column')
                                                    ->options(fn ($get) => self::getTableColumns($get('table_name')))
                                                    ->searchable()
                                                    ->required()
                                                    ->visible(fn ($get) => $get('table_name')),
                                            ]),
                                        Grid::make(3)
                                            ->schema([
                                                Select::make('sort_order')
                                                    ->label('Sort Order')
                                                    ->options([
                                                        'default' => 'Default (Database Order)',
                                                        'asc' => 'Ascending (A-Z)',
                                                        'desc' => 'Descending (Z-A)',
                                                    ])
                                                    ->default('default'),
                                                Toggle::make('allow_create_new')
                                                    ->label('Allow add new')
                                                    ->default(false)
                                                    ->helperText('Users can type a new option; it is saved in form_custom_options (not the source table)'),
                                                Toggle::make('required'),
                                            ]),
                                    ]),

                                Builder\Block::make('date')
                                    ->label('Date')
                                    ->icon('heroicon-o-calendar')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Toggle::make('required')
                                            ->label('Required field')
                                            ->inline(false),
                                    ]),
                                
                                Builder\Block::make('time')
                                    ->label('Time')
                                    ->icon('heroicon-o-clock')
                                    ->schema([
                                        TextInput::make('id')
                                            ->default(fn () => 'q_' . Str::random(8))
                                            ->hidden(),
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Toggle::make('required')
                                            ->label('Required field')
                                            ->inline(false),
                                    ]),
                            ])
                            ->addActionLabel('Add Question')
                            ->collapsible()
                            ->blockNumbers(false),
                    ]),
            ]);
    }
}
