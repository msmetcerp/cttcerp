<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $form->title }} - Academic ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { background-color: #f0ebf8; font-family: 'Inter', sans-serif; }
        .form-header { border-top: 10px solid #673ab7; border-radius: 8px 8px 4px 4px; }
        .card { background: white; border-radius: 8px; border: 1px solid #dadce0; margin-bottom: 12px; padding: 24px; }
        textarea { resize: none; min-height: 100px; }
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
                <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $form->title }}</h1>
                <p class="text-gray-600">{{ $form->description }}</p>
                <hr class="my-4">
                <p class="text-sm text-red-600">* Indicates required question</p>
            </div>

            <form action="{{ route('forms.submit', $form->slug) }}" method="POST">
                @csrf
                @foreach($form->fields as $field)
                    <div class="card">
                        <label class="block text-base font-medium text-gray-900 mb-4">
                            {{ $field['data']['label'] }}
                            @if($field['data']['required'] ?? false) <span class="text-red-600">*</span> @endif
                        </label>

                        @php $type = $field['type']; @endphp

                        @if($type === 'text_input')
                            <input type="text" name="q_{{ $loop->index }}" 
                                placeholder="{{ $field['data']['placeholder'] ?? 'Short answer text' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="w-full border-b border-gray-300 focus:border-purple-600 outline-none py-2 transition-colors">
                        
                        @elseif($type === 'textarea')
                            <textarea name="q_{{ $loop->index }}" 
                                placeholder="{{ $field['data']['placeholder'] ?? 'Long answer text' }}"
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="w-full border-b border-gray-300 focus:border-purple-600 outline-none py-2 transition-colors"></textarea>

                        @elseif($type === 'dropdown')
                            @php
                                $optionsSource = $field['data']['options_source'] ?? 'manual';
                                $enableSearch = $field['data']['enable_search'] ?? false;
                                $sortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($optionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $options = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $sortOrder
                                    );
                                } else {
                                    $options = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $options[$opt['option']] = $opt['option'];
                                    }
                                    // Apply sorting to manual options
                                    if ($sortOrder === 'asc') {
                                        asort($options);
                                    } elseif ($sortOrder === 'desc') {
                                        arsort($options);
                                    }
                                }
                            @endphp
                            
                            @if($enableSearch && $optionsSource === 'database')
                                <div class="relative">
                                    <input type="text" 
                                        placeholder="Search options..." 
                                        class="w-full border border-gray-300 rounded p-2 mb-2 outline-none focus:ring-2 focus:ring-purple-200"
                                        onkeyup="filterDropdownOptions(this, 'dropdown-{{ $loop->index }}')">
                                    <select name="q_{{ $loop->index }}" 
                                        id="dropdown-{{ $loop->index }}"
                                        {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                        class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                        <option value="">Choose</option>
                                        @foreach($options as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <select name="q_{{ $loop->index }}" 
                                    {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                    class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                    <option value="">Choose</option>
                                    @foreach($options as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif

                        @elseif($type === 'multiple_choice')
                            @php
                                $mcOptionsSource = $field['data']['options_source'] ?? 'manual';
                                $mcEnableSearch = $field['data']['enable_search'] ?? false;
                                $mcSortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($mcOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $mcOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $mcSortOrder
                                    );
                                } else {
                                    $mcOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $mcOptions[$opt['option']] = $opt['option'];
                                    }
                                    if ($mcSortOrder === 'asc') {
                                        asort($mcOptions);
                                    } elseif ($mcSortOrder === 'desc') {
                                        arsort($mcOptions);
                                    }
                                }
                            @endphp
                            
                            @if($mcEnableSearch && $mcOptionsSource === 'database')
                                <input type="text" 
                                    placeholder="Search options..." 
                                    class="w-full border border-gray-300 rounded p-2 mb-3 outline-none focus:ring-2 focus:ring-purple-200"
                                    onkeyup="filterRadioOptions(this, 'mc-{{ $loop->index }}')">
                            @endif
                            
                            <div class="space-y-3" id="mc-{{ $loop->index }}">
                                @foreach($mcOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group mc-option" data-label="{{ strtolower($label) }}">
                                        <input type="radio" name="q_{{ $loop->index }}" value="{{ $value }}"
                                            {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                            class="h-4 w-4 text-purple-600 border-gray-300 focus:ring-purple-500">
                                        <span class="text-gray-700 group-hover:text-black">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($type === 'checkboxes')
                            @php
                                $cbOptionsSource = $field['data']['options_source'] ?? 'manual';
                                $cbEnableSearch = $field['data']['enable_search'] ?? false;
                                $cbSortOrder = $field['data']['sort_order'] ?? 'default';
                                
                                if ($cbOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $cbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $cbSortOrder
                                    );
                                } else {
                                    $cbOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $cbOptions[$opt['option']] = $opt['option'];
                                    }
                                    if ($cbSortOrder === 'asc') {
                                        asort($cbOptions);
                                    } elseif ($cbSortOrder === 'desc') {
                                        arsort($cbOptions);
                                    }
                                }
                            @endphp
                            
                            @if($cbEnableSearch && $cbOptionsSource === 'database')
                                <input type="text" 
                                    placeholder="Search options..." 
                                    class="w-full border border-gray-300 rounded p-2 mb-3 outline-none focus:ring-2 focus:ring-purple-200"
                                    onkeyup="filterCheckboxOptions(this, 'cb-{{ $loop->index }}')">
                            @endif
                            
                            <div class="space-y-3" id="cb-{{ $loop->index }}">
                                @foreach($cbOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group cb-option" data-label="{{ strtolower($label) }}">
                                        <input type="checkbox" name="q_{{ $loop->index }}[]" value="{{ $value }}"
                                            class="h-4 w-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                                        <span class="text-gray-700 group-hover:text-black">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($type === 'database_dropdown')
                            @php
                                $dbEnableSearch = $field['data']['enable_search'] ?? false;
                                $dbSortOrder = $field['data']['sort_order'] ?? 'default';
                                $dbOptions = [];
                                
                                if (!empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $dbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        $field['data']['value_column'] ?? null,
                                        $dbSortOrder
                                    );
                                }
                            @endphp
                            
                            @if($dbEnableSearch)
                                <div class="relative">
                                    <input type="text" 
                                        placeholder="Search options..." 
                                        class="w-full border border-gray-300 rounded p-2 mb-2 outline-none focus:ring-2 focus:ring-purple-200"
                                        onkeyup="filterDropdownOptions(this, 'db-dropdown-{{ $loop->index }}')">
                                    <select name="q_{{ $loop->index }}" 
                                        id="db-dropdown-{{ $loop->index }}"
                                        {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                        class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                        <option value="">Choose</option>
                                        @foreach($dbOptions as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <select name="q_{{ $loop->index }}" 
                                    {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                    class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                    <option value="">Choose</option>
                                    @foreach($dbOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif

                        @elseif($type === 'searchable_select')
                            @php
                                $ssSortOrder = $field['data']['sort_order'] ?? 'default';
                                $ssOptions = [];
                                
                                if (!empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $ssOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        null,
                                        $ssSortOrder
                                    );
                                }
                            @endphp
                            <div class="relative" x-data="{ 
                                open: false, 
                                search: '', 
                                selected: '',
                                options: {{ json_encode($ssOptions) }},
                                get filteredOptions() {
                                    if (this.search === '') return this.options;
                                    let filtered = {};
                                    for (let [key, value] of Object.entries(this.options)) {
                                        if (value.toLowerCase().includes(this.search.toLowerCase())) {
                                            filtered[key] = value;
                                        }
                                    }
                                    return filtered;
                                }
                            }" @click.away="open = false">
                                <input type="text" 
                                    x-model="selected"
                                    @focus="open = true"
                                    @input="search = $event.target.value; open = true"
                                    name="q_{{ $loop->index }}" 
                                    placeholder="Type to search..."
                                    {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                    class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200"
                                    autocomplete="off">
                                
                                <div x-show="open" 
                                    x-transition
                                    class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded shadow-lg max-h-60 overflow-auto">
                                    <template x-for="[key, value] in Object.entries(filteredOptions)" :key="key">
                                        <div @click="selected = key; search = ''; open = false"
                                            class="px-4 py-2 hover:bg-purple-50 cursor-pointer border-b border-gray-100"
                                            x-text="value">
                                        </div>
                                    </template>
                                    <div x-show="Object.keys(filteredOptions).length === 0" 
                                        class="px-4 py-2 text-gray-500 italic">
                                        No matching options found
                                    </div>
                                </div>
                                <div class="mt-1 text-xs text-gray-500">Click to search or select from options</div>
                            </div>

                        @elseif($type === 'date')
                            <input type="date" name="q_{{ $loop->index }}" 
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center justify-between mt-6">
                    <button type="submit" class="bg-purple-700 hover:bg-purple-800 text-white font-medium px-6 py-2 rounded transition-colors shadow">
                        Submit
                    </button>
                    <button type="reset" class="text-purple-700 font-medium px-4 py-2 hover:bg-purple-50 rounded transition-colors">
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
        // Filter dropdown options
        function filterDropdownOptions(input, selectId) {
            const filter = input.value.toLowerCase();
            const select = document.getElementById(selectId);
            const options = select.getElementsByTagName('option');
            
            // Skip the first option (placeholder)
            for (let i = 1; i < options.length; i++) {
                const txtValue = options[i].textContent || options[i].innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    options[i].style.display = "";
                } else {
                    options[i].style.display = "none";
                }
            }
            
            // Show "No results" if all options are hidden
            let visibleCount = 0;
            for (let i = 1; i < options.length; i++) {
                if (options[i].style.display !== "none") visibleCount++;
            }
            
            // Add or remove "No results found" option
            let noResultsOption = select.querySelector('.no-results-option');
            if (visibleCount === 0 && filter !== '') {
                if (!noResultsOption) {
                    noResultsOption = document.createElement('option');
                    noResultsOption.className = 'no-results-option';
                    noResultsOption.text = 'No matching options found';
                    noResultsOption.disabled = true;
                    select.appendChild(noResultsOption);
                }
            } else if (noResultsOption) {
                noResultsOption.remove();
            }
        }
        
        // Filter radio options (multiple choice)
        function filterRadioOptions(input, containerId) {
            const filter = input.value.toLowerCase();
            const container = document.getElementById(containerId);
            const labels = container.getElementsByClassName('mc-option');
            
            let visibleCount = 0;
            for (let i = 0; i < labels.length; i++) {
                const labelText = labels[i].getAttribute('data-label');
                if (labelText.indexOf(filter) > -1) {
                    labels[i].style.display = "flex";
                    visibleCount++;
                } else {
                    labels[i].style.display = "none";
                }
            }
            
            // Show no results message
            let noResultsMsg = container.querySelector('.no-results-message');
            if (visibleCount === 0 && filter !== '') {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('p');
                    noResultsMsg.className = 'no-results-message text-gray-500 text-sm italic mt-2';
                    noResultsMsg.textContent = 'No matching options found';
                    container.appendChild(noResultsMsg);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }
        
        // Filter checkbox options
        function filterCheckboxOptions(input, containerId) {
            const filter = input.value.toLowerCase();
            const container = document.getElementById(containerId);
            const labels = container.getElementsByClassName('cb-option');
            
            let visibleCount = 0;
            for (let i = 0; i < labels.length; i++) {
                const labelText = labels[i].getAttribute('data-label');
                if (labelText.indexOf(filter) > -1) {
                    labels[i].style.display = "flex";
                    visibleCount++;
                } else {
                    labels[i].style.display = "none";
                }
            }
            
            // Show no results message
            let noResultsMsg = container.querySelector('.no-results-message');
            if (visibleCount === 0 && filter !== '') {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('p');
                    noResultsMsg.className = 'no-results-message text-gray-500 text-sm italic mt-2';
                    noResultsMsg.textContent = 'No matching options found';
                    container.appendChild(noResultsMsg);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }
    </script>
</body>
</html>
