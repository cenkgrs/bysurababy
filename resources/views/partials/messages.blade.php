@if (session('success_message') || session('error_message'))
@php($ok = (bool) session('success_message'))
<div id="message-modal" class="modal fade" tabindex="-1" role="dialog" aria-modal="true">
	<div class="modal-dialog modal-confirm width-auto">
		<div class="modal-content">
			<div class="modal-header {{ $ok ? 'success' : 'error' }} justify-content-center">
				<div class="icon-box">
					<i class="fa {{ $ok ? 'fa-check' : 'fa-exclamation' }}"></i>
				</div>
				<i class="fa fa-close close" data-bs-dismiss="modal" role="button" aria-label="{{ __('Kapat') }}"></i>
			</div>
			<div class="modal-body text-center">
				<p class="title-main">{{ session('success_message') ?: session('error_message') }}</p>
			</div>
		</div>
	</div>
</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger mt-3">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
