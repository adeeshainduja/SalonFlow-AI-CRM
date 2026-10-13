<x-layouts.super-admin>
    <x-slot name="title">Edit Company - {{ $company->business_name }}</x-slot>

    <!-- Header Section -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('super-admin.companies.index') }}" class="hover:text-amber-400">Companies</a>
                <span>/</span>
                <a href="{{ route('super-admin.companies.show', $company) }}" class="hover:text-amber-400">{{ $company->business_name }}</a>
                <span>/</span>
                <span class="text-white">Edit</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Edit Salon Company Details</h1>
            <p class="text-xs text-slate-400 mt-0.5">Modify tenant metadata, regional settings, and operational status</p>
        </div>

        <a href="{{ route('super-admin.companies.show', $company) }}" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg border border-slate-700">
            ← Cancel & Return
        </a>
    </div>

    <!-- Edit Form Card -->
    <div class="bg-slate-900 rounded-xl border border-slate-800 p-6 shadow-xl max-w-3xl">
        <form method="POST" action="{{ route('super-admin.companies.update', $company) }}" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Business Name <span class="text-rose-400">*</span></label>
                    <input type="text" name="business_name" value="{{ old('business_name', $company->business_name) }}" required
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Tenant Slug Identifier</label>
                    <input type="text" disabled value="{{ $company->name }}"
                           class="w-full bg-slate-950/60 border border-slate-800/60 rounded-lg px-3 py-2 text-slate-500 font-mono">
                    <span class="text-[10px] text-slate-500 mt-1 block">Identifier is permanent to guarantee routing integrity.</span>
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Official Contact Email <span class="text-rose-400">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $company->email) }}" required
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $company->phone) }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-slate-400 mb-1 font-medium">Address</label>
                    <input type="text" name="address" value="{{ old('address', $company->address) }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Country <span class="text-rose-400">*</span></label>
                    <input type="text" name="country" value="{{ old('country', $company->country) }}" required
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Currency <span class="text-rose-400">*</span></label>
                    <input type="text" name="currency" value="{{ old('currency', $company->currency) }}" required
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Timezone <span class="text-rose-400">*</span></label>
                    <input type="text" name="timezone" value="{{ old('timezone', $company->timezone) }}" required
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-slate-400 mb-1 font-medium">Operational Status <span class="text-rose-400">*</span></label>
                    <select name="status" class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-amber-500">
                        <option value="active" {{ old('status', $company->status) === 'active' ? 'selected' : '' }}>Active (Full Access)</option>
                        <option value="suspended" {{ old('status', $company->status) === 'suspended' ? 'selected' : '' }}>Suspended (Access Blocked)</option>
                        <option value="trial" {{ old('status', $company->status) === 'trial' ? 'selected' : '' }}>Trial</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                <a href="{{ route('super-admin.companies.show', $company) }}" class="text-xs text-slate-400 hover:text-white">
                    Cancel
                </a>

                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-layouts.super-admin>
