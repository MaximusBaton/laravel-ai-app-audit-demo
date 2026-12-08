<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Company settings</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('dashboard.settings.update') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="name" value="Company name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $company->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="website" value="Website" />
                    <x-text-input id="website" name="website" type="url" class="mt-1 block w-full" :value="old('website', $company->website)" />
                    <x-input-error :messages="$errors->get('website')" class="mt-2" />
                </div>

                <x-primary-button>Save</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
