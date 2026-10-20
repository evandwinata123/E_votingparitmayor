<?php

use Illuminate\Support\Facades\Auth;

/**
 * Konten halaman Profil bersama untuk admin & superadmin.
 */
$currentUser = $user ?? Auth::user();
$role = $role ?? ($currentUser?->role ?? 'admin');
$roleLabel = $roleLabel ?? ($role === 'superadmin' ? 'Super Admin' : 'Admin');
$dashboardRoute = $dashboardRoute ?? ($role === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard');
$updateRoute = $updateRoute ?? ($role === 'superadmin' ? 'superadmin.profile.update' : 'admin.profile.update');
$fotoRoute = $fotoRoute ?? ($role === 'superadmin' ? 'superadmin.profile.foto.destroy' : 'admin.profile.foto.destroy');
$passwordRoute = $passwordRoute ?? ($role === 'superadmin' ? 'superadmin.profile.password' : 'admin.profile.password');

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$initials = mb_strtoupper(mb_substr((string) ($currentUser?->name ?? '?'), 0, 2));
$fotoUrl = $currentUser?->foto_url;
?>
<style>
    .pf-grid { display: grid; grid-template-columns: 340px 1fr; gap: 18px; align-items: start; }
    @media (max-width: 960px) { .pf-grid { grid-template-columns: 1fr; } }
    .pf-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; box-shadow: 0 2px 10px rgba(15,40,30,.05); }
    .pf-card h2 { margin: 0 0 4px; font-size: 17px; }
    .pf-card .sub { margin: 0 0 18px; color: var(--muted); font-size: 13px; }
    .pf-avatar-wrap { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 10px; }
    .pf-avatar { width: 128px; height: 128px; border-radius: 50%; object-fit: cover; border: 4px solid var(--green-soft); background: var(--green-soft); }
    .pf-avatar-fallback { width: 128px; height: 128px; display: grid; place-items: center; border-radius: 50%; background: var(--green); color: var(--yellow); font-size: 42px; font-weight: 800; border: 4px solid var(--green-soft); }
    .pf-name { margin: 4px 0 0; font-size: 19px; font-weight: 800; }
    .pf-role { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: var(--green-soft); color: var(--green); font-size: 12px; font-weight: 700; }
    .pf-meta { width: 100%; margin-top: 8px; border-top: 1px solid var(--border); padding-top: 12px; display: flex; flex-direction: column; gap: 8px; font-size: 13px; text-align: left; }
    .pf-meta div { display: flex; justify-content: space-between; gap: 12px; }
    .pf-meta dt { color: var(--muted); }
    .pf-meta dd { margin: 0; font-weight: 600; text-align: right; overflow-wrap: anywhere; }
    .pf-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media (max-width: 560px) { .pf-row { grid-template-columns: 1fr; } }
    .pf-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
    .pf-divider { border: 0; border-top: 1px solid var(--border); margin: 26px 0; }
    .pf-photo-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pf-photo-preview { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; border: 3px solid var(--green-soft); background: var(--green-soft); }
    .pf-photo-fallback { width: 72px; height: 72px; display: grid; place-items: center; border-radius: 50%; background: var(--green); color: var(--yellow); font-weight: 800; font-size: 22px; }
    .pf-note { font-size: 12px; color: var(--muted); }
    .btn-danger-outline { border-color: #fecdca !important; color: var(--danger) !important; background: #fff !important; }
    .btn-danger-outline:hover { background: var(--danger-soft) !important; }
</style>
<div class="pf-grid">
    <section class="pf-card" aria-label="Identitas akun">
        <div class="pf-avatar-wrap">
            <?php if ($fotoUrl) : ?>
                <img class="pf-avatar" src="<?php echo $esc($fotoUrl); ?>" alt="Foto profil">
            <?php else : ?>
                <span class="pf-avatar-fallback" aria-hidden="true"><?php echo $esc($initials); ?></span>
            <?php endif; ?>
            <h2 class="pf-name"><?php echo $esc($currentUser?->name); ?></h2>
            <span class="pf-role"><?php echo $esc($roleLabel); ?></span>
            <dl class="pf-meta">
                <div><dt>NIK</dt><dd><?php echo $esc(\App\Models\User::maskNik($currentUser?->nik)); ?></dd></div>
                <div><dt>Email</dt><dd><?php echo $esc($currentUser?->email ?? '-'); ?></dd></div>
                <div><dt>No. HP</dt><dd><?php echo $esc($currentUser?->no_hp ?? '-'); ?></dd></div>
            </dl>
        </div>
    </section>

    <section class="pf-card" aria-label="Ubah profil">
        <h2>Ubah Profil</h2>
        <p class="sub">Perbarui nama tampil, email, nomor HP, dan foto profil Anda.</p>
        <form method="post" action="<?php echo route($updateRoute); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="field">
                <label class="label" for="pf-name">Nama lengkap <span class="req">*</span></label>
                <input type="text" id="pf-name" name="name" class="input" required maxlength="255"
                       value="<?php echo $esc(old('name', $currentUser?->name)); ?>">
            </div>
            <div class="field">
                <label class="label" for="pf-email">Email <span class="req">*</span></label>
                <input type="email" id="pf-email" name="email" class="input" required maxlength="255"
                       value="<?php echo $esc(old('email', $currentUser?->email)); ?>">
            </div>
            <div class="field">
                <label class="label" for="pf-no-hp">Nomor HP / WhatsApp</label>
                <input type="text" id="pf-no-hp" name="no_hp" class="input" maxlength="20" inputmode="tel"
                       placeholder="cth: 0812-3456-7890" value="<?php echo $esc(old('no_hp', $currentUser?->no_hp)); ?>">
                <span class="hint">Opsional. Hanya angka, spasi, dan + - ( ).</span>
            </div>
            <div class="field">
                <span class="label">Foto profil</span>
                <div class="pf-photo-row">
                    <?php if ($fotoUrl) : ?>
                        <img class="pf-photo-preview" id="pf-preview" src="<?php echo $esc($fotoUrl); ?>" alt="Pratinjau foto">
                    <?php else : ?>
                        <span class="pf-photo-fallback" id="pf-preview-fb" aria-hidden="true"><?php echo $esc($initials); ?></span>
                        <img class="pf-photo-preview" id="pf-preview" src="" alt="Pratinjau foto" hidden>
                    <?php endif; ?>
                    <div>
                        <input type="file" id="pf-foto" name="foto" class="input" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <span class="pf-note">JPG / PNG / WebP, maksimal 2MB.</span>
                    </div>
                </div>
            </div>
            <div class="pf-actions">
                <button type="submit" class="btn btn-green">Simpan Perubahan</button>
                <?php if ($fotoUrl) : ?>
                    <button type="submit" class="btn btn-danger-outline" form="pf-del-foto"
                            onclick="return confirm('Hapus foto profil?')">Hapus Foto</button>
                <?php endif; ?>
            </div>
        </form>
        <?php if ($fotoUrl) : ?>
            <form id="pf-del-foto" method="post" action="<?php echo route($fotoRoute); ?>" hidden>
                <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?>
            </form>
        <?php endif; ?>
        <hr class="pf-divider">
        <h2>Ganti Password</h2>
        <p class="sub">Minimal 8 karakter. Wajib memasukkan password lama.</p>
        <form method="post" action="<?php echo route($passwordRoute); ?>">
            <?php echo csrf_field(); ?><?php echo method_field('PUT'); ?>
            <div class="field">
                <label class="label" for="pf-cur">Password lama <span class="req">*</span></label>
                <input type="password" id="pf-cur" name="current_password" class="input" required autocomplete="current-password">
            </div>
            <div class="pf-row">
                <div class="field">
                    <label class="label" for="pf-new">Password baru <span class="req">*</span></label>
                    <input type="password" id="pf-new" name="password" class="input" required minlength="8" autocomplete="new-password">
                </div>
                <div class="field">
                    <label class="label" for="pf-conf">Konfirmasi password baru <span class="req">*</span></label>
                    <input type="password" id="pf-conf" name="password_confirmation" class="input" required minlength="8" autocomplete="new-password">
                </div>
            </div>
            <div class="pf-actions">
                <button type="submit" class="btn btn-yellow">Ganti Password</button>
            </div>
        </form>
    </section>
</div>
<script>
(() => {
    const input = document.getElementById('pf-foto');
    const preview = document.getElementById('pf-preview');
    const fb = document.getElementById('pf-preview-fb');
    if (!input || !preview) return;
    input.addEventListener('change', () => {
        const f = input.files && input.files[0];
        if (!f) return;
        preview.src = URL.createObjectURL(f);
        preview.hidden = false;
        if (fb) fb.hidden = true;
    });
})();
</script>
