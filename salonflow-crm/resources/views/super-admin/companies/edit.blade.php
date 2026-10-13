<x-layouts.app>
    <x-slot name="title">Edit Company - {{ $company->business_name }}</x-slot>

    <!-- Page Header -->
    <x-page-header
        title="Edit Company Details"
        subtitle="Modify tenant metadata, regional settings, and operational status"
        :breadcrumbs="['Companies' => route('super-admin.companies.index'), $company->business_name => route('super-admin.companies.show', $company), 'Edit' => null]">
        <x-slot name="actions">
            <a href="{{ route('super-admin.companies.show', $company) }}" class="btn-secondary text-xs">
                ← Back to Details
            </a>
        </x-slot>
    </x-page-header>

    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl">
            <div class="font-bold mb-1 flex items-center gap-1.5 text-rose-900">
                <span>⚠️</span> Please fix the following errors:
            </div>
            <ul class="list-disc list-inside space-y-1 text-rose-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="salon-card p-6 bg-white border border-gray-200 rounded-xl shadow-xs max-w-3xl">
        <form method="POST" action="{{ route('super-admin.companies.update', $company) }}" class="space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Business Name <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="business_name"
                           value="{{ old('business_name', $company->business_name) }}"
                           required
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Tenant Code / Slug</label>
                    <input type="text"
                           disabled
                           value="{{ $company->name }}"
                           class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-500 font-mono text-xs">
                    <span class="text-[11px] text-gray-500 mt-1 block">Tenant identifier is permanent to guarantee routing integrity.</span>
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Official Contact Email <span class="text-rose-500">*</span></label>
                    <input type="email"
                           name="email"
                           value="{{ old('email', $company->email) }}"
                           required
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Phone</label>
                    <input type="text"
                           name="phone"
                           value="{{ old('phone', $company->phone) }}"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-semibold text-gray-900 mb-1">Address</label>
                    <input type="text"
                           name="address"
                           value="{{ old('address', $company->address) }}"
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Country <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="country"
                           value="{{ old('country', $company->country) }}"
                           required
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Currency <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="currency"
                           value="{{ old('currency', $company->currency) }}"
                           required
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Timezone <span class="text-rose-500">*</span></label>
                    <input type="text"
                           name="timezone"
                           value="{{ old('timezone', $company->timezone) }}"
                           required
                           class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                </div>

                <div>
                    <label class="block font-semibold text-gray-900 mb-1">Operational Status <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-gray-900 focus:outline-none focus:ring-1 focus:ring-navy focus:border-navy text-xs">
                        <option value="active" {{ old('status', $company->status) === 'active' ? 'selected' : '' }}>Active (Authorized)</option>
                        <option value="suspended" {{ old('status', $company->status) === 'suspended' ? 'selected' : '' }}>Suspended (Disabled)</option>
                        <option value="trial" {{ old('status', $company->status) === 'trial' ? 'selected' : '' }}>Trial</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('super-admin.companies.show', $company) }}" class="btn-secondary text-xs py-2 px-4">
                    Cancel
                </a>
                <button type="submit" class="btn-primary text-xs py-2 px-5 font-semibold">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
