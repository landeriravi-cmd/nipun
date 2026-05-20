@extends('install.layouts.master')

@section('title', _lang('install_database'))
@section('container')
    <form action="{{ url('install/database') }}" method="POST" name="form" enctype="multipart/form-data" autocomplete="off">
        @csrf

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-group">
            <label for="software_name">{{ _lang('Software Name') }}</label>
            <input type="text" name="software_name" id="software_name" class="form-control"
                value="{{ old('software_name', config('app.name', 'Nipun India')) }}" placeholder="Software Name" required>
        </div>

        <div class="form-group">
            <label for="host">{{ _lang('install_host') }}</label>
            <input type="text" name="host" id="host" class="form-control" value="{{ old('host', '127.0.0.1') }}" required>
        </div>

        <div class="form-group">
            <label for="username">{{ _lang('install_username') }}</label>
            <input type="text" name="username" id="username" value="{{ old('username', 'root') }}" class="form-control"
                autocomplete="off" autocorrect="off" spellcheck="false" required>
        </div>

        <div class="form-group">
            <label for="password">{{ _lang('install_password') }}</label>
            <input type="password" name="password" id="password" value="{{ old('password') }}" class="form-control"
                placeholder="{{ _lang('Leave blank to keep the password already in .env') }}"
                autocomplete="new-password" autocorrect="off" spellcheck="false">
        </div>

        <div class="form-group">
            <label for="name">{{ _lang('install_name') }}</label>
            <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}"
                placeholder="my_school_db" required
                title="Letters, numbers, underscore only — created automatically if missing">
        </div>

        <div class="form-group">
            <label for="port">{{ _lang('install_port') }}</label>
            <input type="number" name="port" id="port" class="form-control" value="{{ old('port', '3306') }}" required>
        </div>

        <div class="form-group">
            <button type="submit" class="btn pull-right">{{ _lang('install_next') }}</button>
        </div>
    </form>
@endsection
