<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Profil Saya" description="Kelola informasi akun, kata sandi, dan keamanan." />
    </x-slot>

    <div class="max-w-3xl space-y-6">
        @include('profile.partials.update-profile-information-form')

        @include('profile.partials.update-password-form')

        @include('profile.partials.delete-user-form')
    </div>
</x-app-layout>
