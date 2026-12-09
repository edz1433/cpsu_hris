<style>
    .custom-gap .list-group-item {
        margin: 0px;
        padding: 2px;
    }
    .profile-image-container {
        width: 100px !important;
        height: 100px !important;
        border-radius: 50% !important;
        overflow: hidden !important;
        display: inline-block !important;
        position: relative !;
    }

    .profile-image-container img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 50% !important;
    }

    .mtop {
        margin-top: -15px;
    }
    .bg-form{
        background-color:  #e9ecef;
    }
    .form-control:disabled, .form-control[readonly] {
        background-color: #ffffff;
        opacity: 1;
    }
    .form-control-sm {
        height: calc(1.5125rem + 2px);
        padding: .15rem .5rem;
        font-size: .750rem;
        line-height: 1.5;
        border-radius: .2rem;
        background-color: #ffffff !important;
    }
    .btn-sm{
        font-size: 10px !important;
        height: 25px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }
    .select2-container--default.select2-container--disabled .select2-selection--single {
        background-color: #ffffff;
        cursor: default;
    }
    .input-details {
        border: none;
        border-bottom: 1px solid #8f7f7f;
        padding: 0;
        outline: none;
        box-shadow: none;
        width: 260px;
    }
    .c-radio{
        width: 20px; 
        height: 20px; 
        padding-top: 2px;
        width: 20px; 
        height: 20px; 
        padding-top: 2px;
    }
    .c-label{
        border-radius: 3px; 
        padding: 2px; 
        width: 90px; 
        display: inline-block; 
        background-color: #FFFF;
    }
    /* @dark-mode:generated - do not edit by hand, run `npm run dark-css` */
    @media screen {
        html[data-theme="dark"] .bg-form {
            background-color: var(--dm-surface-3);
        }
        html[data-theme="dark"] .form-control:disabled,
        html[data-theme="dark"] .form-control[readonly] {
            background-color: var(--dm-surface);
        }
        html[data-theme="dark"] .form-control-sm {
            background-color: var(--dm-surface) !important;
        }
        html[data-theme="dark"] .select2-container--default.select2-container--disabled .select2-selection--single {
            background-color: var(--dm-surface);
        }
        html[data-theme="dark"] .input-details {
            border: none;
            border-bottom: 1px solid #8f7f7f;
            box-shadow: none;
        }
        html[data-theme="dark"] .c-label {
            background-color: var(--dm-surface);
        }
    }
    /* @dark-mode:end */
</style>