@extends('layouts.shop')

@section('content')
    <section class="grid items-center gap-8 rounded-3xl bg-zinc-100 p-6 sm:p-10
                    lg:grid-cols-[1.15fr_1fr] lg:p-14 dark:bg-zinc-800">
        <div>
            <h1 class="max-w-xl text-4xl leading-tight font-bold tracking-tight sm:text-5xl">
                Tìm cuốn sách tiếp theo của bạn
            </h1>

            <p class="mt-4 max-w-md text-zinc-600 dark:text-zinc-300">
                Khám phá sách theo thể loại, tác giả và mức giá phù hợp với bạn.
            </p>

            <a href="{{ route('books.index') }}"
               class="mt-6 inline-flex rounded-full bg-zinc-950 px-6 py-3 text-sm
                      font-semibold text-white hover:bg-zinc-700
                      dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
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
                    class="aspect-[5/4] w-full rounded-2xl bg-white object-contain
                           p-3 dark:bg-zinc-900"
                >
            @endforeach
        </div>
    </section>
@endsection