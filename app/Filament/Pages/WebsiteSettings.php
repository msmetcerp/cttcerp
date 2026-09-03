<?php

namespace App\Filament\Pages;

use App\Models\CmsSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class WebsiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Website CMS';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Website Settings';

    protected string $view = 'filament.pages.website-settings';

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return 'Website Settings';
    }

    public function mount(): void
    {
        $settings = CmsSetting::query()->pluck('value', 'key')->all();

        if (isset($settings['hero_images']) && is_string($settings['hero_images'])) {
            $decoded = json_decode($settings['hero_images'], true);
            if (is_array($decoded)) {
                $settings['hero_images'] = $decoded;
            }
        }

        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Settings')
                    ->tabs([
                        Tab::make('Organisation')
                            ->schema([
                                TextInput::make('org_name')->label('Organisation name')->required(),
                                TextInput::make('org_short_name')->label('Short name'),
                                TextInput::make('tagline')->columnSpanFull(),
                                TextInput::make('ministry')->label('Ministry / parent body')->columnSpanFull(),
                                FileUpload::make('logo_path')
                                    ->label('Logo')
                                    ->image()
                                    ->disk('public')
                                    ->directory('cms/logo')
                                    ->visibility('public')
                                    ->columnSpanFull(),
                            ])->columns(2),
                        Tab::make('Hero & Video')
                            ->schema([
                                Section::make('Hero Writeups')
                                    ->description('Configure the main text writeups displayed on the homepage hero banner.')
                                    ->schema([
                                        TextInput::make('hero_badge')
                                            ->label('Badge Text')
                                            ->placeholder('e.g. ADMISSIONS 2026'),
                                        TextInput::make('hero_title')
                                            ->label('Homepage Heading / Title')
                                            ->columnSpanFull(),
                                        TextInput::make('hero_programs')
                                            ->label('Subheading / Programs')
                                            ->placeholder('e.g. Diploma | Post Diploma | Postgraduate | Certificate')
                                            ->columnSpanFull(),
                                        TextInput::make('hero_note')
                                            ->label('Highlight Note')
                                            ->placeholder('e.g. Skill Loan enabled for eligible programs')
                                            ->columnSpanFull(),
                                        TextInput::make('hero_cta1_text')
                                            ->label('Primary Button Text')
                                            ->placeholder('e.g. Apply Now'),
                                        TextInput::make('hero_cta1_url')
                                            ->label('Primary Button URL')
                                            ->placeholder('e.g. /admission'),
                                        TextInput::make('hero_cta2_text')
                                            ->label('Secondary Button Text')
                                            ->placeholder('e.g. Explore Courses'),
                                        TextInput::make('hero_cta2_url')
                                            ->label('Secondary Button URL')
                                            ->placeholder('e.g. /courses'),
                                    ])->columns(2),

                                Section::make('Timer & Slider Animation')
                                    ->description('Configure autoplay and how long each slide stays on screen.')
                                    ->schema([
                                        Toggle::make('hero_autoplay')
                                            ->label('Enable Autoplay Slider')
                                            ->default(true),
                                        TextInput::make('hero_slide_duration')
                                            ->label('Image Slide Timer (seconds)')
                                            ->numeric()
                                            ->default(5)
                                            ->placeholder('5')
                                            ->helperText('Seconds each photo slide displays before changing.'),
                                        TextInput::make('hero_video_duration')
                                            ->label('Video Slide Timer (seconds)')
                                            ->numeric()
                                            ->default(10)
                                            ->placeholder('10')
                                            ->helperText('Seconds the video plays before transitioning.'),
                                    ])->columns(3),

                                Section::make('Hero Photos (Slider Images)')
                                    ->description('Upload multiple photos for the hero slider. You can reorder, add, or remove photos here.')
                                    ->schema([
                                        FileUpload::make('hero_images')
                                            ->label('Hero Slider Photos')
                                            ->multiple()
                                            ->reorderable()
                                            ->image()
                                            ->disk('public')
                                            ->directory('cms/hero_images')
                                            ->visibility('public')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Hero Background Video')
                                    ->description('Optionally include a background video in the hero slider.')
                                    ->schema([
                                        Toggle::make('hero_show_video')
                                            ->label('Show Background Video in Slider')
                                            ->default(true),
                                        FileUpload::make('hero_video_path')
                                            ->label('Upload Video File (MP4 / WebM / OGG)')
                                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/ogg'])
                                            ->disk('public')
                                            ->directory('cms/hero_video')
                                            ->visibility('public')
                                            ->columnSpanFull(),
                                        TextInput::make('hero_video_url')
                                            ->label('Or External Video Direct URL')
                                            ->url()
                                            ->placeholder('https://example.com/video.mp4')
                                            ->columnSpanFull(),
                                    ])->columns(2),
                            ]),
                        Tab::make('About')
                            ->schema([
                                Textarea::make('about_intro')->label('Homepage introduction')->rows(5)->columnSpanFull(),
                                Textarea::make('about_body')->label('About (homepage / about page extra)')->rows(6)->columnSpanFull(),
                                Textarea::make('vision')->rows(3)->columnSpanFull(),
                                Textarea::make('mission')->rows(3)->columnSpanFull(),
                            ]),
                        Tab::make('Contact')
                            ->schema([
                                Textarea::make('address')->rows(2)->columnSpanFull(),
                                TextInput::make('phone'),
                                TextInput::make('fax'),
                                TextInput::make('email')->email(),
                                TextInput::make('working_hours'),
                                TextInput::make('weekly_holidays'),
                            ])->columns(2),
                        Tab::make('Social & Footer')
                            ->schema([
                                TextInput::make('whatsapp_url')->label('WhatsApp URL')->url(),
                                TextInput::make('youtube_url')->label('YouTube URL')->url(),
                                TextInput::make('website_url')->label('Legacy website URL')->url(),
                                Textarea::make('gst_text')->label('GST note (HTML allowed)')->rows(3)->columnSpanFull(),
                                Textarea::make('footer_note')->rows(2)->columnSpanFull(),
                            ])->columns(2),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->action('save'),
            Action::make('view_site')
                ->label('View website')
                ->url('/')
                ->openUrlInNewTab()
                ->color('gray'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            if (is_array($value)) {
                $value = json_encode(array_values($value));
            }

            CmsSetting::putValue($key, $value);
        }

        Notification::make()->title('Website settings saved')->success()->send();
    }
}
