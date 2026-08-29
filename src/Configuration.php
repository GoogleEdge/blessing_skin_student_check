<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use App\Services\OptionForm;
use Option;

class Configuration
{
    public function render()
    {
        $form = Option::form(
            'student_check',
            trans('GoogleEdge\\StudentCheck::general.title'),
            function (OptionForm $form): void {
                $form->addMessage(
                    trans('GoogleEdge\\StudentCheck::config.notice'),
                    'warning'
                );

                $form->text(
                    'student_check_motto',
                    trans('GoogleEdge\\StudentCheck::config.motto')
                )
                    ->value(option('student_check_motto', RegistrationFilter::DEFAULT_MOTTO))
                    ->description(trans('GoogleEdge\\StudentCheck::config.motto_description'));

                $form->text(
                    'student_check_qq_group',
                    trans('GoogleEdge\\StudentCheck::config.qq_group')
                )
                    ->value(option('student_check_qq_group', ''))
                    ->description(trans('GoogleEdge\\StudentCheck::config.qq_group_description'));

                $form->text(
                    'student_check_qq_notice_char',
                    trans('GoogleEdge\\StudentCheck::config.qq_notice_char')
                )
                    ->value(option('student_check_qq_notice_char', ''))
                    ->description(trans('GoogleEdge\\StudentCheck::config.qq_notice_char_description'))
                    ->placeholder(trans('GoogleEdge\\StudentCheck::config.qq_notice_char_placeholder'));
            }
        )->handle();

        return view('GoogleEdge\\StudentCheck::config', compact('form'));
    }
}
