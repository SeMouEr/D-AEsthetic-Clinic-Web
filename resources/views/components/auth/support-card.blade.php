@props(['title' => 'Support', 'description' => 'If you need help, contact us directly.'])
<div class="bg-surface-raised rounded-lg shadow-none p-6 border border-border-default">
    <h2 class="text-xl font-semibold text-text-primary mb-2">{{ $title }}</h2>
    <p class="text-text-secondary mb-4">{{ $description }}</p>
    <div class="flex space-x-4">
        <a href="mailto:{{ $clinicContact['email'] }}" class="text-primary underline">Email Support</a>
        <a href="https://wa.me/{{ $clinicContact['whatsapp'] }}" class="text-primary underline">WhatsApp</a>
    </div>
</div>
