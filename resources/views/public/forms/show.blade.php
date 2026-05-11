<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $form->title }} - Academic ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                            <select name="q_{{ $loop->index }}" 
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                <option value="">Choose</option>
                                @php
                                    $optionsSource = $field['data']['options_source'] ?? 'manual';
                                    if ($optionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                        $options = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                            $field['data']['table_name'], 
                                            $field['data']['column_name']
                                        );
                                    } else {
                                        $options = [];
                                        foreach ($field['data']['options'] ?? [] as $opt) {
                                            $options[$opt['option']] = $opt['option'];
                                        }
                                    }
                                @endphp
                                @foreach($options as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>

                        @elseif($type === 'multiple_choice')
                            @php
                                $mcOptionsSource = $field['data']['options_source'] ?? 'manual';
                                if ($mcOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $mcOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name']
                                    );
                                } else {
                                    $mcOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $mcOptions[$opt['option']] = $opt['option'];
                                    }
                                }
                            @endphp
                            <div class="space-y-3">
                                @foreach($mcOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group">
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
                                if ($cbOptionsSource === 'database' && !empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $cbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name']
                                    );
                                } else {
                                    $cbOptions = [];
                                    foreach ($field['data']['options'] ?? [] as $opt) {
                                        $cbOptions[$opt['option']] = $opt['option'];
                                    }
                                }
                            @endphp
                            <div class="space-y-3">
                                @foreach($cbOptions as $value => $label)
                                    <label class="flex items-center space-x-3 cursor-pointer group">
                                        <input type="checkbox" name="q_{{ $loop->index }}[]" value="{{ $value }}"
                                            class="h-4 w-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                                        <span class="text-gray-700 group-hover:text-black">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($type === 'database_dropdown')
                            @php
                                $dbOptions = [];
                                if (!empty($field['data']['table_name']) && !empty($field['data']['column_name'])) {
                                    $dbOptions = \App\Filament\Resources\Forms\Schemas\FormForm::getTableData(
                                        $field['data']['table_name'], 
                                        $field['data']['column_name'],
                                        $field['data']['value_column'] ?? null
                                    );
                                }
                            @endphp
                            <select name="q_{{ $loop->index }}" 
                                {{ ($field['data']['required'] ?? false) ? 'required' : '' }}
                                class="w-full border border-gray-300 rounded p-2 outline-none focus:ring-2 focus:ring-purple-200">
                                <option value="">Choose</option>
                                @foreach($dbOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>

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
</body>
</html>
