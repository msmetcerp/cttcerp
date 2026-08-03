<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $form->title }} - Academic ERP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cttc_logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="{{ asset('css/tom-select.css') }}" rel="stylesheet">
    <script src="{{ asset('js/tom-select.js') }}"></script>
    <style>
        body { background-color: #f0ebf8; font-family: 'Inter', sans-serif; }
        .form-header { border-top: 10px solid #673ab7; border-radius: 8px 8px 4px 4px; }
        .card { background: white; border-radius: 8px; border: 1px solid #dadce0; margin-bottom: 12px; padding: 24px; }
        textarea { resize: none; min-height: 100px; }
        .ts-control { border: none !important; border-bottom: 1px solid #d1d5db !important; padding: 8px 0 !important; border-radius: 0 !important; box-shadow: none !important; }
        .ts-control:focus { border-bottom: 2px solid #673ab7 !important; }
        .ts-wrapper.single .ts-control { background-image: none !important; }
    </style>
</head>
<body class="py-12">
    <div class="max-w-2xl mx-auto px-4">
        @if(session('success'))
            <div class="card border-l-4 border-green-500 bg-green-50">
                <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ $form->title }}</h1>
                <p class="text-gray-700">{{ session('success') }}</p>
                <div class="mt-6">
                    <a href="{{ route('forms.show', $form->slug) }}" class="text-blue-600 hover:underline">Submit another response</a>
                </div>
            </div>
        @else
            <div class="card form-header">
                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ asset('images/cttc_logo.png') }}" alt="CTTC Logo" class="w-12 h-12 object-contain" />
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $form->title }}</h1>
                        <p class="text-gray-500 text-sm">CTTC ERP Portal</p>
                    </div>
                </div>
                <div class="flex justify-end items-start mb-2">
                    @auth
                        <div class="text-xs text-gray-500 text-right">
                            Logged in as<br><span class="font-semibold text-purple-700">{{ auth()->user()->name }}</span>
                        </div>
                    @else
                        <div class="text-right">
                            <a href="{{ route('forms.login', $form->slug) }}" class="text-xs text-purple-700 hover:underline font-medium">Login to record identity</a>
                        </div>
                    @endauth
                </div>
                <p class="text-gray-600">{{ $form->description }}</p>
                @if($form->requires_auth)
                    <div class="mt-4 p-2 bg-purple-50 rounded text-xs text-purple-700 flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        This form requires authentication. Your identity will be recorded with your response.
                    </div>
                @endif
                <hr class="my-4">
                <p class="text-sm text-red-600">* Indicates required question</p>
            </div>

            <form action="{{ route('forms.submit', $form->slug) }}" method="POST" x-data="{ isSubmitting: false }" @submit="if(isSubmitting) { $event.preventDefault(); return false; } isSubmitting = true">
                @csrf
                @foreach($form->fields as $field)
                    <div class="card">
                        <label class="block text-base font-medium text-gray-900 mb-4">
                            {{ $field['data']['label'] }}
                            @if($field['data']['required'] ?? false) <span class="text-red-600">*</span> @endif
                        </label>

                        @php 
                            $type = $field['type'];
                            $fieldName = $field['data']['id'] ?? 'q_' . $loop->index; 
                            $fieldLabel = strtolower($field['data']['label'] ?? '');
                            $defaultValue = '';
                            
                            // Auto-fill logic for Faculty Name
                            if (auth()->check() && (str_contains($fieldLabel, 'faculty name') || str_contains($fieldLabel, 'your name'))) {
                                $defaultValue = auth()->user()->name;
                            }

                            // Auto-fill logic for Start Time
                            if ($type === 'time' && str_contains($fieldLabel, 'start time')) {
                                $defaultValue = now()->format('H:i');
                            }
                            
                            // Check if URL has a value for this field (overrides auto-fill)
                            $isFacultyField = auth()->check() && (str_contains($fieldLabel, 'faculty name') || str_contains($fieldLabel, 'your name'));
                            $isRoomField = str_contains($fieldLabel, 'lab/room number');
                            $isLockedField = ($isFacultyField || $isRoomField) && !(auth()->check() && auth()->user()->hasRole('super_admin'));
                        @endphp

                        @if($type === 'text_input')
                            <input type="text" name="{{ $fieldName }}" 
                                value="{{ $defaultValue }}"
                                placeholder="{{ $field['data']['placeholder'] ?? 'Short answer text' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                {{ $isLockedField ? 'readonly' : '' }}
                                class="w-full border-b border-gray-300 focus:border-purple-600 outline-none py-2 transition-colors {{ $isLockedField ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' }}">
                        
                        @elseif($type === 'textarea')
                            <textarea name="{{ $fieldName }}" 
                                placeholder="{{ $field['data']['placeholder'] ?? 'Long answer text' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="w-full border-b border-gray-300 focus:border-purple-600 outline-none py-2 transition-colors">{{ $defaultValue }}</textarea>

                        @elseif($type === 'dropdown')
                            @php
                                $optionsSource = $field['data']['options_source'] ?? 'manual';
                                $enableSearch = $field['data']['enable_search'] ?? false;
                                $sortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($optionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $options = \App\Filament\Resources\Forms\Schemas\FormForm::getFieldOptions(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $sortOrder,
                                        $form->id,
                                        $fieldName
                                    );
                                } else {
                                    $options = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $options[$opt['option']] = $opt['option'];
                                    }
                                    if ($sortOrder === 'asc') asort($options);
                                    elseif ($sortOrder === 'desc') arsort($options);
                                }
                            @endphp
                            
                            <select name="{{ $fieldName }}" 
                                class="{{ $isLockedField ? '' : 'tom-select' }} w-full"
                                data-allow-create="{{ (! $isLockedField && ($field['data']['allow_create_new'] ?? false) && ($optionsSource === 'database')) ? '1' : '0' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                {{ $isLockedField ? 'disabled' : '' }}>
                                <option value="">Choose</option>
                                @foreach($options as $value => $label)
                                    <option value="{{ $value }}" {{ (string)$value === (string)$defaultValue ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($isLockedField)
                                <input type="hidden" name="{{ $fieldName }}" value="{{ $defaultValue }}">
                            @endif

                        @elseif($type === 'multiple_choice')
                            @php
                                $mcOptionsSource = $field['data']['options_source'] ?? 'manual';
                                $mcSortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($mcOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $mcOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getFieldOptions(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $mcSortOrder,
                                        $form->id,
                                        $fieldName
                                    );
                                } else {
                                    $mcOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $mcOptions[$opt['option']] = $opt['option'];
                                    }
                                    if ($mcSortOrder === 'asc') asort($mcOptions);
                                    elseif ($mcSortOrder === 'desc') arsort($mcOptions);
                                }
                            @endphp
                            
                            <div class="space-y-3" id="mc-{{ $loop->index }}">
                                @foreach($mcOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group mc-option" data-label="{{ strtolower($label) }}">
                                        <input type="radio" name="{{ $fieldName }}" value="{{ $value }}"
                                            {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                            {{ (string)$value === (string)$defaultValue ? 'checked' : '' }}
                                            class="h-4 w-4 text-purple-600 border-gray-300 focus:ring-purple-500">
                                        <span class="text-gray-700 group-hover:text-black">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($type === 'checkboxes')
                            @php
                                $cbOptionsSource = $field['data']['options_source'] ?? 'manual';
                                $cbSortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($cbOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $cbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getFieldOptions(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $cbSortOrder,
                                        $form->id,
                                        $fieldName
                                    );
                                } else {
                                    $cbOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $cbOptions[$opt['option']] = $opt['option'];
                                    }
                                    if ($cbSortOrder === 'asc') asort($cbOptions);
                                    elseif ($cbSortOrder === 'desc') arsort($cbOptions);
                                }
                            @endphp
                            
                            <div class="space-y-3" id="cb-{{ $loop->index }}">
                                @foreach($cbOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group cb-option" data-label="{{ strtolower($label) }}">
                                        <input type="checkbox" name="{{ $fieldName }}[]" value="{{ $value }}"
                                            {{ (is_array($defaultValue) ? in_array($value, $defaultValue) : (string)$value === (string)$defaultValue) ? 'checked' : '' }}
                                            class="h-4 w-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                                        <span class="text-gray-700 group-hover:text-black">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($type === 'database_dropdown')
                            @php
                                $dbSortOrder = $field['data']['sort_order'] ?? 'default';
                                $dbOptions = [];
                                
                                if (!empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $dbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getFieldOptions(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        $field['data']['value_column'] ?? null,
                                        $dbSortOrder,
                                        $form->id,
                                        $fieldName
                                    );
                                }
                            @endphp
                            
                            <select name="{{ $fieldName }}" 
                                class="{{ $isLockedField ? '' : 'tom-select' }} w-full"
                                data-allow-create="{{ (! $isLockedField && ($field['data']['allow_create_new'] ?? false)) ? '1' : '0' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                {{ $isLockedField ? 'disabled' : '' }}>
                                <option value="">Choose</option>
                                @foreach($dbOptions as $value => $label)
                                    <option value="{{ $value }}" {{ (string)$value === (string)$defaultValue ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($isLockedField)
                                <input type="hidden" name="{{ $fieldName }}" value="{{ $defaultValue }}">
                            @endif

                        @elseif($type === 'searchable_select')
                            @php
                                $ssSortOrder = $field['data']['sort_order'] ?? 'default';
                                $ssOptions = [];
                                
                                if (!empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $ssOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getFieldOptions(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $ssSortOrder,
                                        $form->id,
                                        $fieldName
                                    );
                                }
                            @endphp
                            
                            <select name="{{ $fieldName }}" 
                                class="{{ $isLockedField ? '' : 'tom-select' }} w-full"
                                data-allow-create="{{ (! $isLockedField && ($field['data']['allow_create_new'] ?? false)) ? '1' : '0' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                {{ $isLockedField ? 'disabled' : '' }}>
                                <option value="">Type to search...</option>
                                @foreach($ssOptions as $value => $label)
                                    <option value="{{ $value }}" {{ (string)$value === (string)$defaultValue ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($isLockedField)
                                <input type="hidden" name="{{ $fieldName }}" value="{{ $defaultValue }}">
                            @endif

                        @elseif($type === 'date')
                            <input type="date" name="{{ $fieldName }}" 
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                        
                        @elseif($type === 'time')
                            <input type="time" name="{{ $fieldName }}" 
                                value="{{ $defaultValue }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center justify-between mt-6">
                    <button type="submit" 
                        x-bind:disabled="isSubmitting"
                        x-bind:class="{ 'opacity-75 cursor-not-allowed': isSubmitting }"
                        class="bg-purple-700 hover:bg-purple-800 text-white font-medium px-6 py-2 rounded transition-colors shadow inline-flex items-center justify-center min-w-[120px]">
                        <svg x-show="isSubmitting" style="display: none;" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-show="!isSubmitting">Submit</span>
                        <span x-show="isSubmitting" style="display: none;">Submitting...</span>
                    </button>
                    <button type="reset" 
                        x-bind:disabled="isSubmitting"
                        class="text-purple-700 font-medium px-4 py-2 hover:bg-purple-50 rounded transition-colors disabled:opacity-50">
                        Clear form
                    </button>
                </div>
            </form>

            <div class="mt-8 text-center text-xs text-gray-500">
                This content is neither created nor endorsed by the Academic ERP.
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Tom Select on all dropdowns
            document.querySelectorAll('.tom-select').forEach(function(el) {
                const allowCreate = el.dataset.allowCreate === '1';
                new TomSelect(el, {
                    create: allowCreate,
                    createOnBlur: allowCreate,
                    persist: false,
                    sortField: {
                        field: "text",
                        direction: "asc"
                    }
                });
            });

            // Sync form inputs with URL parameters
            const form = document.querySelector('form');
            if (form) {
                const urlParams = new URLSearchParams(window.location.search);
                
                // 1. Pre-fill form from URL on load
                form.querySelectorAll('input, select, textarea').forEach(element => {
                    const name = element.name;
                    if (!name) return;
                    
                    // Handle arrays (checkboxes)
                    if (name.endsWith('[]')) {
                        const cleanName = name.slice(0, -2);
                        const values = urlParams.getAll(cleanName);
                        if (values.length > 0 && element.type === 'checkbox' && values.includes(element.value)) {
                            element.checked = true;
                        }
                    } else if (urlParams.has(name)) {
                        const value = urlParams.get(name);
                        if (element.type === 'radio' || element.type === 'checkbox') {
                            if (element.value === value) element.checked = true;
                        } else {
                            element.value = value;
                            // For Tom Select to reflect the value change
                            if (element.tomselect) {
                                element.tomselect.setValue(value);
                            }
                        }
                    }
                });

                // 2. Update URL when form inputs change
                const updateUrl = () => {
                    const formData = new FormData(form);
                    const newParams = new URLSearchParams();
                    
                    for (const [key, value] of formData.entries()) {
                        // Skip CSRF token and empty values
                        if (key === '_token' || !value) continue;
                        
                        // Handle arrays (checkboxes)
                        if (key.endsWith('[]')) {
                            const cleanKey = key.slice(0, -2);
                            newParams.append(cleanKey, value);
                        } else {
                            newParams.set(key, value);
                        }
                    }
                    
                    const newUrl = window.location.pathname + (newParams.toString() ? '?' + newParams.toString() : '');
                    window.history.replaceState({}, '', newUrl);
                };

                // Listen to input and change events on all form elements
                form.addEventListener('input', updateUrl);
                form.addEventListener('change', updateUrl);
            }
        });
    </script>
</body>
</html>
