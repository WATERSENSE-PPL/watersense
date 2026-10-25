<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi</title>
</head>
<body>
    <h1>Notifikasi</h1>
    @forelse ($notifications as $notification)
        <div>
            <p>{{ $notification->data['message'] ?? 'Notifikasi baru' }}</p>
        </div>
    @empty
        <p>Tidak ada notifikasi.</p>
    @endforelse
    {{ $notifications->links() }}
</body>
</html>
