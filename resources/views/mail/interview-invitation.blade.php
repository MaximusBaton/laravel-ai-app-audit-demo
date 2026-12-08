<x-mail::message>
# Hi {{ $application->name }},

Thank you for applying for **{{ $application->job->title }}** at {{ $application->job->company->name }}.

We would like to invite you to an interview. A member of our team will contact you shortly to find a time that works for you.

Best regards,<br>
{{ $application->job->company->name }}
</x-mail::message>
