@extends('layout')

@section('content')
    <h1>My RSVPs</h1>

    @if($rsvps->isEmpty())
        <p class="empty">No RSVPs yet. Pick a place and join.</p>
    @else
        <table class="table">
            <thead>
                <tr>
                    <th>Place</th>
                    <th>Status</th>
                    <th>Bring a friend</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($rsvps as $rsvp)
                    <tr>
                        <td><a href="{{ route('places.show', $rsvp->place) }}">{{ $rsvp->place->name }}</a></td>
                        <td>{{ $rsvp->status }}</td>
                        <td>{{ $rsvp->bring_friend ? 'yes' : 'no' }}</td>
                        <td>
                            @if($rsvp->isJoined())
                                <form action="{{ route('rsvps.cancel', $rsvp) }}" method="post" class="inline-form">
                                    {{ csrf_token() }}
                                    <button type="submit" class="button button-danger">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
