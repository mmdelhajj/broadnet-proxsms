{{-- Reusable AI message writer. Pass the target textarea id: @include('partials.ai-generate', ['target' => 'sms-body']) --}}
@php($targetId = $target ?? 'sms-body')
<div class="input-group mb-2 ai-generate" data-target="{{ $targetId }}">
    <span class="input-group-text bg-body"><i class="bi bi-stars text-primary"></i></span>
    <input type="text" class="form-control ai-prompt" placeholder="Describe the SMS for AI to write (e.g. 20% off sale this weekend)">
    <button type="button" class="btn btn-outline-secondary ai-btn">Generate</button>
</div>
