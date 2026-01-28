@extends('layouts.app')

@section('title', 'User')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen User</h2>
    <a href="{{ route('users.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Tambah User
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            @php
                                $roleLabels = [
                                    'superadmin' => 'Super Admin',
                                    'admin' => 'Admin',
                                    'leader_cashier' => 'Leader Kasir',
                                    'cashier' => 'Kasir',
                                    'manager' => 'Manajer',
                                ];
                                $roleBadge = match ($user->role) {
                                    'admin' => 'danger',
                                    'superadmin' => 'dark',
                                    'leader_cashier' => 'warning',
                                    'manager' => 'info',
                                    default => 'primary',
                                };
                            @endphp
                            <td><span class="badge bg-{{ $roleBadge }}">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</span></td>
                            <td>
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                @if(auth()->user()->isAdmin() || auth()->user()->isSuperadmin())
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteUserModal{{ $user->id }}" 
                                            {{ $user->id === auth()->id() || (auth()->user()->isAdmin() && $user->role === 'superadmin') ? 'disabled' : '' }}>
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                        
                        <!-- Delete Confirmation Modal -->
                        <div class="modal fade" id="deleteUserModal{{ $user->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form action="{{ route('users.destroy', $user) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                <i class="bi bi-exclamation-triangle text-danger"></i> Konfirmasi Hapus User
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            @if($user->id === auth()->id())
                                                <div class="alert alert-danger d-flex align-items-center" role="alert">
                                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                                    <div>
                                                        <strong>Tidak dapat menghapus!</strong> Anda tidak dapat menghapus user yang sedang login.
                                                    </div>
                                                </div>
                                                <p>Gunakan user lain untuk menghapus akun ini atau hubungi Superadmin.</p>
                                            @elseif(auth()->user()->isAdmin() && $user->role === 'superadmin')
                                                <div class="alert alert-danger d-flex align-items-center" role="alert">
                                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                                    <div>
                                                        <strong>Tidak dapat menghapus!</strong> Admin tidak dapat menghapus Superadmin.
                                                    </div>
                                                </div>
                                                <p>Hanya Superadmin yang dapat menghapus akun Superadmin lain.</p>
                                            @else
                                                <div class="alert alert-warning d-flex align-items-center" role="alert">
                                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                                    <div>
                                                        <strong>Perhatian!</strong> User ini akan dihapus secara sementara (soft delete).
                                                    </div>
                                                </div>
                                                
                                                <p>Apakah Anda yakin ingin menghapus user berikut ini?</p>
                                                
                                                <div class="border rounded p-3 bg-light">
                                                    <div class="row">
                                                        <div class="col-sm-3"><strong>Nama:</strong></div>
                                                        <div class="col-sm-9">{{ $user->name }}</div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-sm-3"><strong>Email:</strong></div>
                                                        <div class="col-sm-9">{{ $user->email }}</div>
                                                    </div>
                                                    <div class="row mt-2">
                                                        <div class="col-sm-3"><strong>Role:</strong></div>
                                                        <div class="col-sm-9">
                                                            <span class="badge bg-{{ $roleBadge }}">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-3">
                                                    <small class="text-muted">
                                                        <i class="bi bi-info-circle"></i> 
                                                        User yang dihapus dapat dipulihkan melalui menu Recycle Bin.
                                                    </small>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="bi bi-x-circle"></i> Tutup
                                            </button>
                                            @if($user->id !== auth()->id() && !(auth()->user()->isAdmin() && $user->role === 'superadmin'))
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="bi bi-trash"></i> Ya, Hapus User
                                                </button>
                                            @endif
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">Tidak ada user</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection
