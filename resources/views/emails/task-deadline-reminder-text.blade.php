@php
    $deadlineFormatted = $task->deadline_at
        ? $task->deadline_at->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y, H:i').' WIB'
        : '-';
@endphp
@if ($isHardWarning)
OLAH WAKTU - PERINGATAN KERAS PRIORITAS TINGGI

Tugas prioritas kamu melewati batas waktu dan masih belum ditandai selesai.
Status: {{ $overdueSummary }}

Judul Tugas : {{ $task->title }}
@if ($task->description)
Catatan     : {{ $task->description }}
@endif
Deadline    : {{ $deadlineFormatted }}

Segera selesaikan tugas ini sekarang dan tandai tuntas melalui tautan berikut:
{{ $completeUrl }}

Atau buka daftar tugas Olah Waktu:
{{ $tasksUrl }}
@elseif ($isAfternoonPriority)
OLAH WAKTU - PENGINGAT SORE (17:50 WIB)

Sudah sore! Kamu memiliki tugas prioritas tinggi dengan deadline malam ini yang masih belum selesai.

Judul Tugas : {{ $task->title }}
@if ($task->description)
Catatan     : {{ $task->description }}
@endif
Deadline    : {{ $deadlineFormatted }}

Jika tugas ini sudah selesai dikerjakan, tandai tuntas langsung lewat tautan berikut:
{{ $completeUrl }}

Atau buka daftar tugas Olah Waktu:
{{ $tasksUrl }}
@else
OLAH WAKTU - NOTIFIKASI TUGAS

{{ $isOverdue ? 'Deadline tugas ini sudah terlewat dan belum ditandai selesai.' : 'Pengingat: deadline tugas kamu tinggal 2 hari lagi.' }}

Judul Tugas : {{ $task->title }}
@if ($task->description)
Catatan     : {{ $task->description }}
@endif
Deadline    : {{ $deadlineFormatted }}

Tandai sudah selesai:
{{ $completeUrl }}

Buka Olah Waktu:
{{ $tasksUrl }}
@endif

--
Email ini dikirim otomatis oleh Olah Waktu. Tautan konfirmasi selesai berlaku 7 hari.
