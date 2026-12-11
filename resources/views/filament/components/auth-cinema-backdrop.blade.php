@if($posters->isNotEmpty())
    <div class="admin-auth-cinema" aria-hidden="true">
        <div class="admin-auth-cinema__wash"></div>
        <div class="admin-auth-cinema__rail admin-auth-cinema__rail--one">
            @foreach($posters->take(9) as $poster)
                <img src="{{ $poster->poster_url }}" alt="" width="140" height="210" decoding="async">
            @endforeach
        </div>
        <div class="admin-auth-cinema__rail admin-auth-cinema__rail--two">
            @foreach($posters->slice(9)->take(9) as $poster)
                <img src="{{ $poster->poster_url }}" alt="" width="140" height="210" decoding="async">
            @endforeach
        </div>
    </div>
@endif
