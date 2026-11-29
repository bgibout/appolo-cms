<div class="in">
    <x-tete :surtitre="$data['surtitre'] ?? null" :titre="$data['titre'] ?? null" :intro="$data['intro'] ?? null" :options="$options" />
    <div class="team">
        @foreach ($data['membres'] ?? [] as $m)
            <div class="member">
                <div class="av">@if (\Appolo\Cms\Models\Media::cached($m['photo_media'] ?? null))<x-media :id="$m['photo_media']" :alt="$m['prenom'] ?? ''" sizes="96px" />@else{{ mb_substr($m['prenom'] ?? '?', 0, 1) }}@endif</div>
                <b>{{ $m['prenom'] ?? '' }}</b>
                @if (filled($m['roles'] ?? null))
                    <ul class="roles">@foreach (preg_split('/\s*·\s*/u', $m['roles']) as $role)<li>{{ $role }}</li>@endforeach</ul>
                @endif
            </div>
        @endforeach
    </div>
</div>
