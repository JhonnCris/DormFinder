@extends('layouts.app')

@section('title', 'Post a place – Dorm/BH Finder')
@section('body_class', 'page-owner')

@section('content')
<main id="main" class="owner-wrap">
    <div id="ownerRoot"><p class="muted">Loading…</p></div>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/owner.js') }}"></script>
@endpush
