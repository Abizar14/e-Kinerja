@extends('errors.layout')
@section('kode', '503')
@section('judul', 'Aplikasi sedang dalam perbaikan')
@section('pesan', 'e-Kinerja sedang diperbarui dan akan kembali sebentar lagi.')
@section('tombol')
    <a href="{{ url()->current() }}" class="tombol-primer">Muat ulang</a>
@endsection
