<section id="comentarios" class="site-shell public-comments" aria-labelledby="comments-heading">
    <div class="comments-header">
        <div class="comments-header__copy">
            <div class="comments-header__title-row">
                <h2 id="comments-heading">La conversación</h2>
                @if($publicComments->total() > 0)
                    <span class="comments-count-badge">
                        <x-heroicon-s-chat-bubble-left-right class="size-3.5" />
                        {{ $publicComments->total() }} {{ $publicComments->total() === 1 ? 'comentario' : 'comentarios' }}
                    </span>
                @endif
            </div>
            <p>Comparte tu opinión sin spoilers. Los comentarios se revisan antes de publicarse.</p>
        </div>
    </div>

    @include('account.feedback')

    @auth
        @php
            $composerUser = auth()->user();
            $composerIsMember = $composerUser->isMember();
            $composerBadge = $composerIsMember ? $composerUser->membershipBadge() : null;
        @endphp
        <div class="comments-composer">
            <div class="comments-composer__user">
                <span @class(['comments-composer__avatar', 'comments-avatar--member' => $composerIsMember]) aria-hidden="true">
                    {{ Str::upper(Str::substr($composerUser->name, 0, 1)) }}
                </span>
                <span class="comments-composer__name">
                    Escribiendo como <strong>{{ $composerUser->name }}</strong>
                </span>
                @if($composerIsMember && $composerBadge)
                    <span class="membership-badge membership-badge--{{ $composerBadge['color'] }}">
                        <x-heroicon-s-star class="size-2.5" />
                        {{ $composerBadge['label'] }}
                    </span>
                @endif
                <span class="comments-composer__tag">
                    <x-heroicon-o-shield-check class="size-3.5" /> Moderación activa
                </span>
            </div>

            <form class="account-form comments-form" method="POST" action="{{ route('account.comments.store', [$type, $item->id]) }}" x-data="accountForm" @input="if ($event.target.name) dirty = true" @click.window="guardNavigation($event)" @beforeunload.window="guardUnload($event)" @submit="if (sending) $event.preventDefault(); else sending = true" novalidate>
                @csrf
                <label for="comment-body" class="sr-only">Tu comentario</label>
                <textarea id="comment-body" name="body" rows="3" required maxlength="2000" placeholder="¿Qué te ha parecido esta historia? Comparte tus impresiones con la comunidad..." @error('body') aria-invalid="true" aria-describedby="error-body" @enderror>{{ old('body') }}</textarea>
                @include('account.error', ['field' => 'body'])

                <div class="comments-composer__footer">
                    <span class="comments-composer__hint">
                        <x-heroicon-o-information-circle class="size-4" />
                        Sin spoilers de la trama
                    </span>
                    <button class="series-button series-button--primary comments-submit-button" type="submit" :disabled="sending">
                        <x-heroicon-s-paper-airplane class="size-4" />
                        <span x-text="sending ? 'Enviando…' : 'Enviar para revisión'">Enviar para revisión</span>
                    </button>
                </div>
                @include('account.draft-dialog')
            </form>
        </div>
    @else
        <div class="comments-guest-card">
            <div class="comments-guest-card__content">
                <div class="comments-guest-card__icon" aria-hidden="true">
                    <x-heroicon-o-chat-bubble-bottom-center-text class="size-6 text-indigo-300" />
                </div>
                <div>
                    <h3 class="comments-guest-card__title">Únete a la conversación</h3>
                    <p class="comments-guest-card__desc">Accede a tu cuenta para compartir tu opinión y valorar este título con otros cinéfilos.</p>
                </div>
            </div>
            <a class="series-button series-button--primary" href="{{ route('login', ['return' => parse_url(\App\Services\MediaCatalog::url($item), PHP_URL_PATH)]) }}">
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-4" />
                <span>Accede a tu cuenta</span>
            </a>
        </div>
    @endauth

    <div class="comments-feed">
        @forelse($publicComments as $comment)
            @php
                $authorIsMember = $comment->user?->isMember() ?? false;
                $authorBadge = $authorIsMember ? $comment->user->membershipBadge() : null;
            @endphp
            <article class="comment-card account-row">
                <div class="comment-card__header account-row__meta">
                    <div class="comment-card__author">
                        <span @class(['comment-card__avatar', 'comments-avatar--member' => $authorIsMember]) aria-hidden="true">
                            {{ Str::upper(Str::substr($comment->user->name, 0, 1)) }}
                        </span>
                        <strong>{{ $comment->user->name }}</strong>
                        @if($authorIsMember && $authorBadge)
                            <span class="membership-badge membership-badge--{{ $authorBadge['color'] }}">
                                <x-heroicon-s-star class="size-2.5" />
                                {{ $authorBadge['label'] }}
                            </span>
                        @endif
                    </div>
                    <time datetime="{{ $comment->created_at->toAtomString() }}" class="comment-card__time">
                        <x-heroicon-o-clock class="size-3.5" />
                        {{ $comment->created_at->format('d/m/Y') }}
                    </time>
                </div>
                <div class="comment-card__body">
                    <p class="account-plaintext">{{ $comment->body }}</p>
                </div>
            </article>
        @empty
            <div class="comments-empty-card">
                <div class="comments-empty-card__icon" aria-hidden="true">
                    <x-heroicon-o-chat-bubble-left-right class="size-8" />
                </div>
                <h3>Todavía no hay comentarios publicados</h3>
                <p>¿Quieres empezar la conversación? Comparte lo que te ha parecido esta historia.</p>
            </div>
        @endforelse
    </div>

    @if($publicComments->hasPages())
        <div class="comments-pagination">
            {{ $publicComments->fragment('comentarios')->links() }}
        </div>
    @endif
</section>
