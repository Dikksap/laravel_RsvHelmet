<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Auth\Pages\EditProfile;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Profile extends EditProfile
{
    protected static ?string $title = 'Profil Saya';

    protected static ?string $navigationLabel = 'Profil Saya';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun')
                    ->description('Nama dan email yang dipakai untuk masuk ke panel admin.')
                    ->columns(2)
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                    ]),
                Section::make('Ubah Kata Sandi')
                    ->description('Kosongkan jika kata sandi tidak ingin diubah.')
                    ->columns(2)
                    ->schema([
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ]),
            ]);
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Profil diperbarui')
            ->body('Perubahan pada akun Anda sudah disimpan.');
    }

    protected function getEmailChangeVerificationSentNotification(string $newEmail): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Permintaan perubahan email dikirim')
            ->body("Silakan cek {$newEmail} untuk memverifikasi perubahan alamat email.");
    }
}
