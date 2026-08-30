<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use Blessing\Rejection;
use Illuminate\Http\Request;

class RegistrationFilter
{
    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Reject a registration unless the three student identity fields are valid.
     *
     * The filter runs before Blessing Skin creates the User model, so it is
     * also the security boundary for clients that do not use our JavaScript.
     *
     * @param mixed $can the value returned by earlier can_register filters
     *
     * @return mixed
     */
    public function filter($can)
    {
        if ($can instanceof Rejection) {
            return $can;
        }

        $result = StudentIdentity::validate([
            'real_name' => $this->request->input('real_name'),
            'class_code' => $this->request->input('class_code'),
            'seat_number' => $this->request->input('seat_number'),
        ]);

        if ($result['error'] !== null) {
            return $this->reject('messages.'.$result['error']);
        }

        return $can;
    }

    private function reject(string $key): Rejection
    {
        return new Rejection(trans('GoogleEdge\\StudentCheck::'.$key));
    }
}
