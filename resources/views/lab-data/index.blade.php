<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Lab</title>
</head>
<body>
    <h1>Data Lab</h1>
    @foreach ($labData as $item)
        <div>
            <p>{{ $item->lab_name ?? 'Lab' }} - {{ $item->sampled_at }}</p>
        </div>
    @endforeach
    {{ $labData->links() }}
</body>
</html>
