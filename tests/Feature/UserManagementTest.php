<?php

namespace Tests\Feature;

use App\Filament\Pages\Profile;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_user_list_page_renders_existing_users(): void
    {
        User::factory()->create(['name' => 'Budi Santoso']);

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_users_can_be_created_through_filament(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Siti Aminah',
                'email' => 'siti@example.com',
                'password' => 'rahasia123',
                'passwordConfirmation' => 'rahasia123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'siti@example.com')->sole();

        $this->assertSame('Siti Aminah', $user->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_password_must_be_confirmed_when_a_user_is_created(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Tanpa Konfirmasi',
                'email' => 'tanpa@example.com',
                'password' => 'rahasia123',
                'passwordConfirmation' => 'bedaSekali123',
            ])
            ->call('create')
            ->assertHasFormErrors(['passwordConfirmation']);

        $this->assertDatabaseMissing('users', ['email' => 'tanpa@example.com']);
    }

    public function test_users_can_be_edited_without_changing_the_password(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama']);
        $password = $user->password;

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame($password, $user->password);
    }

    public function test_editing_a_user_can_replace_the_password(): void
    {
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'password' => 'sandiBaru123',
                'passwordConfirmation' => 'sandiBaru123',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('sandiBaru123', $user->fresh()->password));
    }

    public function test_the_logged_in_account_cannot_be_deleted(): void
    {
        Livewire::test(ListUsers::class)
            ->assertTableActionDisabled(DeleteAction::class, auth()->user());
    }

    public function test_profile_page_renders_for_the_logged_in_user(): void
    {
        $this->get('/admin/profile')
            ->assertOk()
            ->assertSee('Profil Saya');
    }

    public function test_the_user_menu_links_to_the_profile_page(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('/admin/profile', escape: false);
    }

    public function test_profile_can_be_updated_without_changing_the_password(): void
    {
        $user = auth()->user();
        $password = $user->password;

        Livewire::test(Profile::class)
            ->fillForm(['name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame($password, $user->password);
    }

    public function test_profile_password_can_be_changed_with_the_current_password(): void
    {
        $user = auth()->user();

        Livewire::test(Profile::class)
            ->fillForm([
                'password' => 'sandiBaru123',
                'passwordConfirmation' => 'sandiBaru123',
                'currentPassword' => 'password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('sandiBaru123', $user->fresh()->password));
    }
}
