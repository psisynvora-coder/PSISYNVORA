<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationMail;
use App\Mail\PasswordResetMail;
use App\Mail\UsernameRecoveryMail;
use App\Models\AccountRecoveryToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountRecoveryAndEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'Siswa']);
        Role::firstOrCreate(['name' => 'Admin']);
        Role::firstOrCreate(['name' => 'Owner']);
    }

    private function makeUser(string $role, string $username, ?string $email, bool $verified = true, string $password = 'OldPass@123'): User
    {
        $user = User::create([
            'name' => $role . ' ' . $username,
            'username' => $username,
            'email' => $email,
            'email_verified_at' => ($email && $verified) ? now() : null,
            'status' => 'aktif',
            'password' => Hash::make($password),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_siswa_registration_email_validation_verification_and_full_recovery_flow(): void
    {
        Mail::fake();

        // Existing account to test duplicate email rejection
        $this->makeUser('Siswa', 'existing_siswa', 'terpakai@iec.test', true);

        // 1. Registrasi dengan email kosong -> ditolak
        $this->post('/buat-akun', [
            'username' => 'siswa_baru1',
            'email' => '',
            'password' => 'Siswa@123',
            'password_confirmation' => 'Siswa@123',
        ])->assertSessionHasErrors('email');

        // 2. Registrasi dengan email tidak valid -> ditolak
        $this->post('/buat-akun', [
            'username' => 'siswa_baru1',
            'email' => 'bukan-email',
            'password' => 'Siswa@123',
            'password_confirmation' => 'Siswa@123',
        ])->assertSessionHasErrors('email');

        // 3. Registrasi dengan email duplikat -> ditolak
        $this->post('/buat-akun', [
            'username' => 'siswa_baru1',
            'email' => 'terpakai@iec.test',
            'password' => 'Siswa@123',
            'password_confirmation' => 'Siswa@123',
        ])->assertSessionHasErrors('email');

        // 4. Registrasi dengan email valid -> berhasil & kirim email verifikasi
        $verifyUrl = null;
        $this->post('/buat-akun', [
            'username' => 'siswa_baru1',
            'email' => 'siswa.baru@iec.test',
            'password' => 'Siswa@123',
            'password_confirmation' => 'Siswa@123',
        ])->assertRedirect('/siswa/dashboard');

        $siswa = User::where('username', 'siswa_baru1')->firstOrFail();
        $this->assertSame('siswa.baru@iec.test', $siswa->email);
        $this->assertNull($siswa->email_verified_at);

        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use (&$verifyUrl) {
            $verifyUrl = $mail->verifyUrl;
            return $mail->hasTo('siswa.baru@iec.test');
        });
        $this->assertNotNull($verifyUrl);

        // Sebelum email diverifikasi, lupa username tidak mengirim email (tetapi pesan tetap aman / anti-enumerasi)
        $this->post('/logout');
        $this->post(route('account.recovery.username'), ['email' => 'siswa.baru@iec.test'])
            ->assertRedirect(route('account.recovery', ['tab' => 'username']))
            ->assertSessionHas('success');
        Mail::assertNotSent(UsernameRecoveryMail::class);

        // 5. Verifikasi email melalui tautan token
        $this->get($verifyUrl)->assertRedirect(route('iec.login'))->assertSessionHas('success');
        $this->assertNotNull($siswa->fresh()->email_verified_at);

        // 6. Lupa username setelah verifikasi -> username dikirim ke email (tanpa password)
        $this->post(route('account.recovery.username'), ['email' => 'siswa.baru@iec.test'])
            ->assertRedirect(route('account.recovery', ['tab' => 'username']))
            ->assertSessionHas('success');

        Mail::assertSent(UsernameRecoveryMail::class, function (UsernameRecoveryMail $mail) use ($siswa) {
            return $mail->hasTo('siswa.baru@iec.test') && $mail->user->username === $siswa->username;
        });

        // 7. Lupa password -> tautan reset dikirim ke email
        $resetUrl = null;
        $this->post(route('account.recovery.password'), ['email' => 'siswa.baru@iec.test'])
            ->assertRedirect(route('account.recovery', ['tab' => 'password']))
            ->assertSessionHas('success');

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$resetUrl) {
            $resetUrl = $mail->resetUrl;
            return $mail->hasTo('siswa.baru@iec.test');
        });
        $this->assertNotNull($resetUrl);

        // 8. Buka form reset & ubah password -> berhasil, password ter-hash, role tidak berubah
        $this->get($resetUrl)->assertOk()->assertSee('Buat Kata Sandi Baru');
        $this->post($resetUrl, [
            'password' => 'NewSiswaPass@2026',
            'password_confirmation' => 'NewSiswaPass@2026',
        ])->assertRedirect(route('iec.login'))->assertSessionHas('success');

        $siswaFresh = $siswa->fresh();
        $this->assertTrue(Hash::check('NewSiswaPass@2026', $siswaFresh->password));
        $this->assertTrue($siswaFresh->hasRole('Siswa'));

        // 9. Menggunakan token yang sudah dipakai -> ditolak
        $this->get($resetUrl)->assertRedirect(route('account.recovery', ['tab' => 'password']))->assertSessionHasErrors('token');
        $this->post($resetUrl, [
            'password' => 'AnotherPass@2026',
            'password_confirmation' => 'AnotherPass@2026',
        ])->assertRedirect(route('account.recovery', ['tab' => 'password']))->assertSessionHasErrors('token');

        // 10. Menggunakan token kedaluwarsa -> ditolak (maju 2 menit agar melewati jendela rate limit)
        $this->travel(2)->minutes();
        $expiredUrl = null;
        Mail::fake();
        $this->post(route('account.recovery.password'), ['email' => 'siswa.baru@iec.test']);
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use (&$expiredUrl) {
            $expiredUrl = $mail->resetUrl;
            return true;
        });
        AccountRecoveryToken::where('user_id', $siswa->id)
            ->where('type', AccountRecoveryToken::TYPE_PASSWORD_RESET)
            ->whereNull('used_at')
            ->update(['expires_at' => now()->subMinutes(5)]);

        $this->get($expiredUrl)->assertRedirect(route('account.recovery', ['tab' => 'password']))->assertSessionHasErrors('token');

        // Login menggunakan password baru berhasil
        $this->post(route('iec.login.submit'), [
            'role' => 'siswa',
            'username' => 'siswa_baru1',
            'password' => 'NewSiswaPass@2026',
        ])->assertRedirect(route('siswa.dashboard'));
    }

    public function test_admin_creation_duplicate_rejection_verification_recovery_and_owner_isolation(): void
    {
        Mail::fake();

        $owner = $this->makeUser('Owner', 'owner_utama', 'owner@iec.test', true);

        // 1. Owner membuat akun Admin dengan email duplikat (milik Owner) -> ditolak
        $this->actingAs($owner)->post(route('owner.admins.store'), [
            'name' => 'Admin Kedua',
            'username' => 'admin_baru',
            'email' => 'owner@iec.test',
            'password' => 'AdminPass@123',
            'password_confirmation' => 'AdminPass@123',
        ])->assertSessionHasErrors('email');

        // 2. Owner membuat akun Admin dengan email valid & unik -> berhasil & kirim verifikasi
        $verifyUrl = null;
        $this->actingAs($owner)->post(route('owner.admins.store'), [
            'name' => 'Admin Operasional',
            'username' => 'admin_baru',
            'email' => 'admin.baru@iec.test',
            'password' => 'AdminPass@123',
            'password_confirmation' => 'AdminPass@123',
        ])->assertRedirect(route('owner.admins.index'))->assertSessionHas('success');

        $admin = User::where('username', 'admin_baru')->firstOrFail();
        $this->assertTrue($admin->hasRole('Admin'));
        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use (&$verifyUrl) {
            $verifyUrl = $mail->verifyUrl;
            return $mail->hasTo('admin.baru@iec.test');
        });

        // 3. Verifikasi email Admin
        $this->post('/logout');
        $this->get($verifyUrl)->assertRedirect(route('iec.login'))->assertSessionHas('success');
        $this->assertNotNull($admin->fresh()->email_verified_at);

        // 4. Admin lupa username & lupa password -> berhasil
        $this->post(route('account.recovery.username'), ['email' => 'admin.baru@iec.test'])->assertSessionHas('success');
        Mail::assertSent(UsernameRecoveryMail::class, fn (UsernameRecoveryMail $m) => $m->hasTo('admin.baru@iec.test') && $m->user->username === 'admin_baru');

        $resetUrl = null;
        $this->post(route('account.recovery.password'), ['email' => 'admin.baru@iec.test'])->assertSessionHas('success');
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $m) use (&$resetUrl) {
            $resetUrl = $m->resetUrl;
            return $m->hasTo('admin.baru@iec.test');
        });

        $this->post($resetUrl, [
            'password' => 'AdminNewPass@2026',
            'password_confirmation' => 'AdminNewPass@2026',
        ])->assertRedirect(route('iec.login'))->assertSessionHas('success');

        // 5. Login Admin dengan password baru berhasil
        $this->post(route('iec.login.submit'), [
            'role' => 'admin',
            'username' => 'admin_baru',
            'password' => 'AdminNewPass@2026',
        ])->assertRedirect(route('admin.dashboard'));

        // 6. Admin tidak dapat mengakses pengelolaan akun Owner/Admin (403)
        $this->actingAs($admin->fresh())->get(route('owner.admins.index'))->assertForbidden();
        $this->actingAs($admin->fresh())->post(route('owner.admins.email.update', $owner->id), [
            'email' => 'hijack@iec.test',
        ])->assertForbidden();
    }

    public function test_owner_email_update_with_verification_recovery_and_legacy_account_completion(): void
    {
        Mail::fake();

        $owner = $this->makeUser('Owner', 'owner_iec', 'owner.lama@iec.test', true);

        // 1. Owner melihat & memperbarui email -> disimpan di pending_email, akses & email lama tetap utuh sebelum diverifikasi
        $this->actingAs($owner)->get(route('account.settings'))->assertOk()->assertSee('owner.lama@iec.test');

        $verifyNewEmailUrl = null;
        $this->actingAs($owner)->post(route('account.settings.email.update'), [
            'email' => 'owner.baru@iec.test',
        ])->assertSessionHas('success');

        $ownerMid = $owner->fresh();
        $this->assertSame('owner.lama@iec.test', $ownerMid->email);
        $this->assertSame('owner.baru@iec.test', $ownerMid->pending_email);
        $this->actingAs($ownerMid)->get(route('owner.dashboard'))->assertOk();

        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $m) use (&$verifyNewEmailUrl) {
            $verifyNewEmailUrl = $m->verifyUrl;
            return $m->hasTo('owner.baru@iec.test');
        });

        // 2. Verifikasi email baru Owner -> aktif, pending_email dibersihkan
        $this->actingAs($ownerMid)->get($verifyNewEmailUrl)->assertRedirect(route('account.settings'))->assertSessionHas('success');
        $ownerVerified = $owner->fresh();
        $this->assertSame('owner.baru@iec.test', $ownerVerified->email);
        $this->assertNull($ownerVerified->pending_email);
        $this->assertNotNull($ownerVerified->email_verified_at);

        // 3. Owner lupa username & reset password menggunakan email baru -> login kembali berhasil & akses Owner tetap utuh
        $this->post('/logout');
        $this->post(route('account.recovery.username'), ['email' => 'owner.baru@iec.test'])->assertSessionHas('success');
        Mail::assertSent(UsernameRecoveryMail::class, fn (UsernameRecoveryMail $m) => $m->hasTo('owner.baru@iec.test') && $m->user->username === 'owner_iec');

        $ownerResetUrl = null;
        $this->post(route('account.recovery.password'), ['email' => 'owner.baru@iec.test'])->assertSessionHas('success');
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $m) use (&$ownerResetUrl) {
            $ownerResetUrl = $m->resetUrl;
            return $m->hasTo('owner.baru@iec.test');
        });

        $this->post($ownerResetUrl, [
            'password' => 'OwnerNewPass@2026',
            'password_confirmation' => 'OwnerNewPass@2026',
        ])->assertRedirect(route('iec.login'))->assertSessionHas('success');

        $this->post(route('iec.login.submit'), [
            'role' => 'owner',
            'username' => 'owner_iec',
            'password' => 'OwnerNewPass@2026',
        ])->assertRedirect(route('owner.dashboard'));
        $this->assertTrue($owner->fresh()->hasRole('Owner'));

        // 4. Akun lama tanpa email dapat melengkapi & memverifikasi email tanpa menghapus akun/mengubah username atau role
        $this->post('/logout');
        $legacySiswa = $this->makeUser('Siswa', 'siswa_lama_noemail', null, false);
        $legacyVerifyUrl = null;

        $this->actingAs($legacySiswa)->post(route('account.settings.email.update'), [
            'email' => 'siswa.lama@iec.test',
        ])->assertSessionHas('success');

        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $m) use (&$legacyVerifyUrl) {
            $legacyVerifyUrl = $m->verifyUrl;
            return $m->hasTo('siswa.lama@iec.test');
        });

        $this->actingAs($legacySiswa->fresh())->get($legacyVerifyUrl)->assertRedirect(route('account.settings'))->assertSessionHas('success');
        $legacyFresh = $legacySiswa->fresh();
        $this->assertSame('siswa_lama_noemail', $legacyFresh->username);
        $this->assertSame('siswa.lama@iec.test', $legacyFresh->email);
        $this->assertTrue($legacyFresh->hasVerifiedRecoveryEmail());
        $this->assertTrue($legacyFresh->hasRole('Siswa'));
    }

    public function test_owner_can_permanently_delete_admin_account_and_block_login(): void
    {
        $owner = $this->makeUser('Owner', 'owner_del', 'owner.del@iec.test', true);
        $admin = $this->makeUser('Admin', 'admin_resign', 'admin.resign@iec.test', true);
        $siswa = $this->makeUser('Siswa', 'siswa_safe', 'siswa.safe@iec.test', true);

        // Admin tidak boleh menghapus akun Admin lain (403)
        $this->actingAs($admin)->delete(route('owner.admins.destroy', $admin->id))->assertForbidden();

        // Owner tidak boleh menghapus akun Owner sendiri atau akun Siswa lewat endpoint Admin (403)
        $this->actingAs($owner)->delete(route('owner.admins.destroy', $owner->id))->assertForbidden();
        $this->actingAs($owner)->delete(route('owner.admins.destroy', $siswa->id))->assertForbidden();

        // Owner menghapus akun Admin yang sudah tidak bekerja -> berhasil permanen
        $this->actingAs($owner)
            ->delete(route('owner.admins.destroy', $admin->id))
            ->assertRedirect(route('owner.admins.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $admin->id]);

        // Mantan admin tidak bisa login lagi sebagai Admin
        $this->post('/logout');
        $this->post(route('iec.login.submit'), [
            'role' => 'admin',
            'username' => 'admin_resign',
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
