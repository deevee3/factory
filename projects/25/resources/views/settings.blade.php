@extends('layouts.app')

@section('title', 'Org settings')

@section('content')
    <div class="card">
        <h1>Org settings</h1>
        <p class="muted">
            {{ $org->name }} · {{ $org->license_status }} license.
            Theme values below are applied to org pages when the Org License is paid.
        </p>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="org_name">Organization name</label>
            <input type="text" id="org_name" name="org_name" value="{{ $org->name }}" required>

            <label for="contact_email">Contact email</label>
            <input type="email" id="contact_email" name="contact_email" value="{{ $org->contact_email }}" required>

            <label for="app_name">App name (defaults to {{ config('theme.name') }})</label>
            <input type="text" id="app_name" name="app_name" value="{{ $theme->app_name }}">

            <label for="logo_direction">Logo direction</label>
            <input type="text" id="logo_direction" name="logo_direction" value="{{ $theme->logo_direction }}">

            <div class="row">
                <div>
                    <label for="primary_color">Primary color</label>
                    <input type="text" id="primary_color" name="primary_color" value="{{ $theme->palette_json['primary'] }}">
                </div>
                <div>
                    <label for="accent_color">Accent color</label>
                    <input type="text" id="accent_color" name="accent_color" value="{{ $theme->palette_json['accent'] }}">
                </div>
            </div>

            <div class="row">
                <div>
                    <label for="background_color">Background color</label>
                    <input type="text" id="background_color" name="background_color" value="{{ $theme->palette_json['background'] }}">
                </div>
                <div>
                    <label for="text_color">Text color</label>
                    <input type="text" id="text_color" name="text_color" value="{{ $theme->palette_json['text'] }}">
                </div>
            </div>

            <label for="display_font">Display font</label>
            <input type="text" id="display_font" name="display_font" value="{{ $theme->typography_json['display'] }}">

            <label for="ui_font">UI font</label>
            <input type="text" id="ui_font" name="ui_font" value="{{ $theme->typography_json['ui'] }}">

            <label for="voice_tone">Voice</label>
            <input type="text" id="voice_tone" name="voice_tone" value="{{ $theme->voice_tone }}">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Staff and client access</h2>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Role</th>
                    <th>Change role</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($members as $member)
                    <tr>
                        <td>{{ $member->name }} ({{ $member->email }})</td>
                        <td>{{ $member->role }}</td>
                        <td>
                            <form method="POST" action="{{ route('settings.access') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $member->id }}">
                                <select name="role">
                                    <option value="admin" {{ $member->role === 'admin' ? 'selected' : '' }}>admin</option>
                                    <option value="staff" {{ $member->role === 'staff' ? 'selected' : '' }}>staff</option>
                                    <option value="client" {{ $member->role === 'client' ? 'selected' : '' }}>client</option>
                                </select>
                                <button type="submit" class="button secondary">Update</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
