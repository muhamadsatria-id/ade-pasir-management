<!DOCTYPE html>
<html lang="id">
<body style="font-family:Arial,sans-serif;color:#161a14">
    <h2>Backup Database TB Ade Pasir</h2>
    <p>Backup database berhasil dibuat.</p>
    <table>
        <tr><td><strong>Waktu backup</strong></td><td>: {{ $backupTime }}</td></tr>
        <tr><td><strong>Ukuran file</strong></td><td>: {{ $backupSize }}</td></tr>
        <tr><td><strong>Nama file</strong></td><td>: {{ basename($backupPath) }}</td></tr>
    </table>
    <p>File database terdapat sebagai lampiran email ini.</p>
</body>
</html>
