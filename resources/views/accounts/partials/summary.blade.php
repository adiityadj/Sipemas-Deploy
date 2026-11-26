<aside class="panel staff-panel staff-stack account-summary" aria-labelledby="account-summary-heading" data-motion-reveal>
    <span class="account-summary-icon" aria-hidden="true"><x-ui-icon name="user" /></span>
    <div>
        <h2 id="account-summary-heading">{{ $account->name }}</h2>
        <p class="staff-muted">{{ $account->email ?? 'Email belum terdaftar' }}</p>
    </div>
    <dl>
        <dt>Peran saat ini</dt>
        <dd><span class="role-chip role-chip--{{ $account->role }}">{{ $roleLabel }}</span></dd>
    </dl>
</aside>
