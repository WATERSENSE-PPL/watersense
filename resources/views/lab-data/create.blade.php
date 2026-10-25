<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Input Data Lab</title>
</head>
<body>
    <h1>Input Data Lab</h1>
    <form method="POST" action="{{ route('lab-data.store') }}">
        @csrf
        <label>Business ID</label>
        <input type="number" name="business_id" required>
        <label>Waste Type</label>
        <select name="waste_type">
            <option value="raw">raw</option>
            <option value="treated">treated</option>
        </select>
        <label>Sample Date</label>
        <input type="date" name="sampled_at" required>
        <label>pH</label>
        <input type="number" step="0.01" name="ph">
        <button type="submit">Simpan</button>
    </form>
</body>
</html>
