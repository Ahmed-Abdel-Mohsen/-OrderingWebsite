<div class="space-y-4">
    <div>
        <x-input-label for="code" :value="__('Code')" />
        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code', $coupon->code ?? '')" required />
        <x-input-error class="mt-2" :messages="$errors->get('code')" />
    </div>
    <div>
        <x-input-label for="discount_type" :value="__('Discount Type')" />
        <select id="discount_type" name="discount_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            <option value="percentage" @selected(old('discount_type', $coupon->discount_type ?? '') === 'percentage')>{{ __('Percentage') }}</option>
            <option value="fixed" @selected(old('discount_type', $coupon->discount_type ?? '') === 'fixed')>{{ __('Fixed Amount') }}</option>
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('discount_type')" />
    </div>
    <div>
        <x-input-label for="value" :value="__('Value')" />
        <x-text-input id="value" name="value" type="number" step="0.01" class="mt-1 block w-full" :value="old('value', $coupon->value ?? '')" required />
        <x-input-error class="mt-2" :messages="$errors->get('value')" />
    </div>
    <div>
        <x-input-label for="expires_at" :value="__('Expires At')" />
        <x-text-input id="expires_at" name="expires_at" type="datetime-local" class="mt-1 block w-full" :value="old('expires_at', isset($coupon) && $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '')" />
        <x-input-error class="mt-2" :messages="$errors->get('expires_at')" />
    </div>
    <div>
        <x-input-label for="usage_limit" :value="__('Usage Limit')" />
        <x-text-input id="usage_limit" name="usage_limit" type="number" class="mt-1 block w-full" :value="old('usage_limit', $coupon->usage_limit ?? '')" />
        <x-input-error class="mt-2" :messages="$errors->get('usage_limit')" />
    </div>
    <div class="flex items-center">
        <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600" @checked(old('is_active', $coupon->is_active ?? true))>
        <label for="is_active" class="ms-2 text-sm text-gray-600">{{ __('Active') }}</label>
    </div>
</div>
