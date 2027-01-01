@extends('layouts.admin')

@section('title', 'Ubah Anggota')
@section('heading', 'Ubah anggota')

@section('header_actions')
    <button type="submit" form="memberForm" class="btn btn--primary admin-topbar__save">
        <x-icon name="check" width="16" height="16" />
        Simpan perubahan
    </button>
@endsection

@section('content')
    @include('admin.members._form')
@endsection
