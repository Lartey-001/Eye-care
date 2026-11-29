<x-mail::message>
# New website enquiry

**Topic:** {{ $topic->label() }}

<x-mail::table>
| | |
|:--|:--|
| Name | @mdtext($name) |
| Email | @mdtext($email) |
| Phone | @mdtext($phone ?: '—') |
| Organisation | @mdtext($organisation ?: '—') |
</x-mail::table>

**Message**

<x-mail::panel>
@mdtext($body)
</x-mail::panel>

Reply to this email to answer @mdtext($name) directly.

{{ config('eyecare.company.name') }} website
</x-mail::message>
