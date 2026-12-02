@extends('layout.mainlayout-hrd')

@section('content-wrapper')
    <div class="main-content-header">
        <h1>IT Support &amp; Maintenance</h1>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('hrd-it-ticket-index') }}">IT Support</a></li>
            <li class="breadcrumb-item active"><span class="active">Detail &amp; Eksekusi Work Order IT</span></li>
        </ol>
    </div>

    @include('humanresources.ga.it-ticket.wo-detail')
@endsection
