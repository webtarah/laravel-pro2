<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;
use Modules\Auth\Enums\ContactType;
use Modules\Auth\Enums\VerificationActionType;
use Modules\Auth\Services\VerificationCodeService;

//use Modules\Auth\Http\Requests\Base\BaseAuthRequest;
//use Modules\Auth\Services\VerificationCodeService;

class SendVerificationRequest extends FormRequest //BaseAuthRequest
{

    public ContactType $contactType;
    public function prepareForValidation()
    {
        $this->contactType = ContactType::detectContactType($this->input('contact') ?? '' ) ;
       // $this->prepareContactType();
       // $this->prepareAction();
    }

    public function authorize(): bool
    {
       /* if($this->action === VerificationActionType::CHANGE_INFO && !Auth::check()) {
            return false;
        }*/

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    { //dd('dddd');
        return [
            'action' => [
                'bail',
                'required',
                'string',
                new Enum(VerificationActionType::class),
            ],
            'contact' => [
                'bail',
                'required',
                'string',
                ...$this->getContactValidationRules(),
            ]
        ];
    }

    public function getContactValidationRules() : array
    {
        $verification = VerificationActionType::tryFrom($this->input('action'));

        if (! $verification) { return []; }

        if($this->contactType == ContactType::EMAIL){
            return [
              'email:rfc,dns',
               Rule::when($verification->isContactNeedToBeUnique(),[
                   'unique:users,email'
               ]),
                Rule::when($verification->isContactNeedToBeExsit(),[
                    'exists::users,email'
                ])
            ];
        }

        return [
            'phone:mobile',
            Rule::when($verification->isContactNeedToBeUnique(),[
                'unique:users,phone'
            ]),
            Rule::when($verification->isContactNeedToBeExsit(),[
                'exists::users,phone'
            ])
        ];
    }

    public function after() : array
    {
       return [
           function(Validator $validator) {
               if($validator->errors()->isNotEmpty()) {
                   return;
               }

               $contact = $this->input('contact');
               $action = VerificationActionType::tryFrom($this->input('action'));
               $contactType = $this->contactType;

               $retryTime = ( new VerificationCodeService)->getRetryTime($contact,$action,$contactType);

               if($retryTime){
                   $validator->errors()->add('contact',__('auth::validationContent.content_retry_time',['retry_time' => abs(round($retryTime))]));
               }
           }
       ];
    }
}


