@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')
@section('description')
Sesi kerja Anda telah berakhir. Silakan <a class="font-medium text-[#1b3b2b] underline underline-offset-2" href="{{ url('/') }}">masuk kembali</a> atau buka dashboard untuk memulai sesi baru.
@endsection
