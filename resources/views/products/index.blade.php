@extends('products.layout')

@section('content')
    <div class="row mb-3">
        <div class="col-lg-12 d-flex justify-content-between align-items-center">
            <h2>Laravel 10 CRUD Example</h2>
            <div class="d-flex gap-2">
                <button id="apm-simulate-btn" type="button" class="btn btn-warning">Simulate All APM Events</button>
                <a class="btn btn-success" href="{{ route('products.create') }}">Create New Product</a>
            </div>
        </div>
    </div>

    <div id="apm-simulator-status" class="alert alert-info d-none mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <strong id="apm-status-text">Running APM simulation...</strong>
            <span id="apm-progress-count" class="badge bg-dark">0 / 0</span>
        </div>
        <div id="apm-results-log" class="mt-2 small" style="max-height: 180px; overflow-y: auto;"></div>
    </div>

    @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p class="mb-0">{{ $message }}</p>
        </div>
    @endif

    <table class="table table-bordered">
        <tr>
            <th>No</th>
            <th>Name</th>
            <th>Details</th>
            <th width="280px">Action</th>
        </tr>
        @foreach ($products as $product)
        <tr>
            <td>{{ ++$i }}</td>
            <td>{{ $product->name }}</td>
            <td>{{ $product->detail }}</td>
            <td>
                <form action="{{ route('products.destroy', $product->id) }}" method="POST">
                    <a class="btn btn-info" href="{{ route('products.show', $product->id) }}">Show</a>
                    <a class="btn btn-primary" href="{{ route('products.edit', $product->id) }}">Edit</a>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        @endforeach
    </table>

    {!! $products->links() !!}

    <script>
        document.getElementById('apm-simulate-btn').addEventListener('click', async function () {
            const btn = this;
            const statusBox = document.getElementById('apm-simulator-status');
            const statusText = document.getElementById('apm-status-text');
            const progressCount = document.getElementById('apm-progress-count');
            const resultsLog = document.getElementById('apm-results-log');

            const endpoints = [
                '/apm/exceptions/runtime',
                '/apm/exceptions/invalid-argument',
                '/apm/exceptions/logic',
                '/apm/exceptions/division-by-zero',
                '/apm/exceptions/type-error',
                '/apm/exceptions/pdo',
                '/apm/exceptions/caught',
                '/apm/errors/warning',
                '/apm/errors/notice',
                '/apm/errors/deprecated',
                '/apm/errors/user-error',
                '/apm/errors/undefined-key',
                '/apm/http-failure/400',
                '/apm/http-failure/401',
                '/apm/http-failure/403',
                '/apm/http-failure/404',
                '/apm/http-failure/422',
                '/apm/http-failure/429',
                '/apm/http-failure/500',
                '/apm/http-failure/502',
                '/apm/http-failure/503',
                '/apm/http-failure/504',
                '/apm/transactions/fast',
                '/apm/transactions/medium',
                '/apm/transactions/slow',
                '/apm/transactions/very-slow',
                '/apm/transactions/cpu-heavy',
                '/apm/transactions/random',
                '/apm/database/fast',
                '/apm/database/slow',
                '/apm/database/very-slow',
                '/apm/database/multiple',
                '/apm/database/error',
                '/apm/external/fast',
                '/apm/external/slow',
                '/apm/external/very-slow',
                '/apm/external/curl-fast',
                '/apm/external/curl-slow',
                '/apm/external/curl-very-slow',
                '/apm/external/failure-404',
                '/apm/external/failure-500',
                '/apm/external/timeout',
                '/apm/external/dns-error',
                '/apm/trace/full',
                '/apm/trace/slow-with-error'
            ];

            btn.disabled = true;
            btn.textContent = 'Simulating...';
            statusBox.classList.remove('d-none', 'alert-success');
            statusBox.classList.add('alert-info');
            resultsLog.innerHTML = '';

            let completed = 0;
            progressCount.textContent = `0 / ${endpoints.length}`;

            for (const url of endpoints) {
                const start = performance.now();
                try {
                    const res = await fetch(url);
                    const ms = Math.round(performance.now() - start);
                    resultsLog.innerHTML += `<div><code>${url}</code> &rarr; <strong>HTTP ${res.status}</strong> (${ms}ms)</div>`;
                } catch (err) {
                    const ms = Math.round(performance.now() - start);
                    resultsLog.innerHTML += `<div><code>${url}</code> &rarr; <strong class="text-danger">Network Error</strong> (${ms}ms)</div>`;
                }
                completed++;
                progressCount.textContent = `${completed} / ${endpoints.length}`;
                resultsLog.scrollTop = resultsLog.scrollHeight;
            }

            statusBox.classList.remove('alert-info');
            statusBox.classList.add('alert-success');
            statusText.textContent = 'APM simulation complete! All events triggered.';
            btn.disabled = false;
            btn.textContent = 'Simulate All APM Events';
        });
    </script>
@endsection
