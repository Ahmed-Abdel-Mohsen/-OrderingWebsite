<form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap gap-4 items-end mb-6">
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('From') }}</label>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">{{ __('To') }}</label>
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm">
    </div>
    @isset($filters['group_by'])
        <div>
            <label class="block text-sm font-medium text-gray-700">{{ __('Group By') }}</label>
            <select name="group_by" class="mt-1 rounded-md border-gray-300 shadow-sm">
                <option value="day" @selected(($filters['group_by'] ?? 'day') === 'day')>{{ __('Day') }}</option>
                <option value="week" @selected(($filters['group_by'] ?? '') === 'week')>{{ __('Week') }}</option>
                <option value="month" @selected(($filters['group_by'] ?? '') === 'month')>{{ __('Month') }}</option>
            </select>
        </div>
    @endisset
    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">{{ __('Apply') }}</button>
</form>
