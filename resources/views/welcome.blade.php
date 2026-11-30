@extends('layouts.shop')

@section('content')
    <section class="grid items-center gap-8 rounded-3xl bg-surface p-6 sm:p-10
                    lg:grid-cols-[1.15fr_1fr] lg:p-14">
        <div>
            <h1 class="max-w-xl text-4xl leading-tight font-bold tracking-tight sm:text-5xl">
                Tìm cuốn sách tiếp theo của bạn
            </h1>

            <p class="mt-4 max-w-md text-ink-muted">
                Khám phá sách theo thể loại, tác giả và mức giá phù hợp với bạn.
            </p>

            <a href="{{ route('books.index') }}"
               class="mt-6 inline-flex rounded-full bg-brand px-6 py-3 text-sm
                      font-semibold text-on-brand hover:bg-brand-hover">
                Khám phá ngay
            </a>
        </div>

        <div class="mx-auto grid w-full max-w-md grid-cols-2 gap-3 sm:gap-4">
            @foreach ([
                'nha-gia-kim' => 'Nhà Giả Kim',
                'dac-nhan-tam' => 'Đắc Nhân Tâm',
                'clean-code' => 'Clean Code',
                'designing-data-intensive-applications' => 'Designing Data-Intensive Applications',
            ] as $slug => $title)
                <img
                    src="{{ asset('images/demo/'.$slug.'.svg') }}"
                    alt="{{ $title }}"
                    class="aspect-[5/4] w-full rounded-2xl bg-paper object-contain
                           p-3"
                >
            @endforeach
        </div>
    </section>
@endsection