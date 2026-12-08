@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Phân trang" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; width: 100%;">
        <div style="font-size: 13px; color: #6B5559;">
            Hiển thị
            <strong style="color: #241417;">{{ $paginator->firstItem() }}</strong>
            –
            <strong style="color: #241417;">{{ $paginator->lastItem() }}</strong>
            trên tổng
            <strong style="color: #241417;">{{ $paginator->total() }}</strong>
            kết quả
        </div>

        <div style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
            {{-- Nút Trước --}}
            @if ($paginator->onFirstPage())
                <span style="display: inline-flex; align-items: center; justify-content: center; height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid #EADFDC; background: #FAF5F3; color: #B8A5A8; font-size: 13px; cursor: not-allowed;">
                    ‹ Trước
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="display: inline-flex; align-items: center; justify-content: center; height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; background: #FFFFFF; color: #241417; font-size: 13px; font-weight: 500; text-decoration: none;">
                    ‹ Trước
                </a>
            @endif

            {{-- Các số trang --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span style="display: inline-flex; align-items: center; justify-content: center; height: 34px; padding: 0 8px; color: #6B5559; font-size: 13px;">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" style="display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; background: #8B1E2D; color: #FFFFFF; font-size: 13px; font-weight: 600;">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" style="display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; border: 1px solid #DCCAC6; background: #FFFFFF; color: #241417; font-size: 13px; font-weight: 500; text-decoration: none;">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Nút Sau --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="display: inline-flex; align-items: center; justify-content: center; height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid #DCCAC6; background: #FFFFFF; color: #241417; font-size: 13px; font-weight: 500; text-decoration: none;">
                    Sau ›
                </a>
            @else
                <span style="display: inline-flex; align-items: center; justify-content: center; height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid #EADFDC; background: #FAF5F3; color: #B8A5A8; font-size: 13px; cursor: not-allowed;">
                    Sau ›
                </span>
            @endif
        </div>
    </nav>
@endif

