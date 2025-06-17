<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>可类云 控制台</title>
  <meta name="renderer" content="webkit">
  <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="//cdn.staticfile.net/layui/2.9.13/css/layui.css" rel="stylesheet">
  <style>
    :root {
      --sitebar_width: 160px;
    }

    .title-22 {
      color: grey
    }

    #xxx {
      width: calc(100vw - var(--sitebar_width));
      height: calc(100vh - 60px);
      border: 0;
    }

    .layui-layout-admin .layui-side,
    .layui-layout-admin .layui-logo {
      width: var(--sitebar_width);
      font-size: 20px;
      font-weight: 500;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
    }

    .layui-body,
    .layui-layout-left {
      left: var(--sitebar_width);
    }

    body {
      overflow: hidden;
    }

    .layui-nav .layui-nav-item a {
      text-align: left;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
      font-size: 16px !important;
    }

    .layui-nav .layui-nav-item a .icon {
      font-size: 20px;
      margin-right: 10px;
      /* margin-left: 5px; */
    }

    .layui-bg-black {
      background-color: #23292e !important;
    }

    .layui-this>a,
    .layui-this>a:hover {
      background-color: #2174ff !important;
    }

    .search-input {
      text-size-adjust: none;
      --color-primary-default-ucenter: #fe2c55;
      --color-primary-disable-ucenter: rgba(254, 44, 85, .34);
      --color-primary-hover-ucenter: #d21b46;
      --color-secondary-default-ucenter: #f2f2f4;
      --color-secondary-hover-ucenter: #e4e4e6;
      --color-tertiary-hover-ucenter: rgba(37, 38, 50, .04);
      --color-bg-b1-ucenter-white-ucenter: #fff;
      --color-bg-toast-ucenter: #33343f;
      --const-text-white-ucenter: #fff;
      --color-text-t0-ucenter: #000;
      --color-text-t1-ucenter: #161823;
      --color-text-t2-ucenter: rgba(22, 24, 35, .75);
      --color-text-t3-ucenter: rgba(22, 24, 35, .6);
      --color-text-t4-ucenter: rgba(22, 24, 35, .34);
      --color-link-blue-ucenter: #04498d;
      --color-bg-b1-ucenter: #f9f9fa;
      --Light-bg-b2-ucenter: #f2f2f4;
      --Light-text-t2-ucenter: rgba(22, 24, 35, .75);
      --color-tertiary-active-ucenter: rgba(37, 38, 50, .08);
      --Light-line-l3-ucenter: rgba(22, 24, 35, .06);
      --color-line-l3-ucenter: rgba(22, 24, 35, .06);
      --radius-large_1-ucenter: 12px;
      --radius-large_2-ucenter: 16px;
      --radius-small_1-ucenter: 4px;
      --semi-spacing-extra-loose-ucenter: 32px;
      --swiper-theme-color: #007aff;
      --scale-factor: 1;
      --white: 255, 255, 255;
      --black: 0, 0, 0;
      --primary-50: 255, 232, 233;
      --primary-100: 255, 194, 198;
      --primary-200: 255, 157, 166;
      --primary-300: 254, 119, 137;
      --primary-400: 254, 81, 110;
      --primary-500: 255, 44, 85;
      --primary-600: 210, 27, 70;
      --primary-700: 165, 14, 55;
      --primary-800: 121, 5, 40;
      --primary-900: 77, 0, 25;
      --neutral-50: 249, 249, 250;
      --neutral-100: 242, 242, 244;
      --neutral-200: 228, 228, 230;
      --neutral-300: 201, 201, 204;
      --neutral-400: 146, 147, 153;
      --neutral-500: 92, 93, 102;
      --neutral-600: 78, 79, 89;
      --neutral-700: 65, 66, 76;
      --neutral-800: 51, 52, 63;
      --neutral-900: 37, 38, 50;
      --neutral-950: 22, 24, 35;
      --neutral-1000: 6, 7, 22;
      --green-50: 232, 255, 237;
      --green-100: 181, 243, 198;
      --green-200: 135, 230, 163;
      --green-300: 92, 218, 134;
      --green-400: 54, 205, 109;
      --green-500: 19, 193, 90;
      --green-600: 12, 164, 78;
      --green-700: 7, 135, 66;
      --green-800: 3, 106, 54;
      --green-900: 0, 77, 41;
      --yellow-50: 255, 254, 232;
      --yellow-100: 254, 250, 189;
      --yellow-200: 253, 242, 147;
      --yellow-300: 252, 232, 104;
      --yellow-400: 251, 220, 63;
      --yellow-500: 250, 206, 21;
      --yellow-600: 207, 161, 13;
      --yellow-700: 163, 122, 7;
      --yellow-800: 120, 85, 3;
      --yellow-900: 77, 51, 0;
      --blue-50: 232, 248, 255;
      --blue-100: 189, 232, 254;
      --blue-200: 147, 214, 253;
      --blue-300: 105, 193, 251;
      --blue-400: 63, 169, 250;
      --blue-500: 22, 142, 249;
      --blue-600: 14, 110, 206;
      --blue-700: 7, 80, 163;
      --blue-800: 3, 53, 120;
      --blue-900: 0, 31, 77;
      --dark-blue-50: 232, 247, 255;
      --dark-blue-100: 170, 210, 232;
      --dark-blue-200: 117, 172, 209;
      --dark-blue-300: 71, 137, 187;
      --dark-blue-400: 34, 103, 164;
      --dark-blue-500: 4, 73, 141;
      --dark-blue-600: 3, 60, 125;
      --dark-blue-700: 2, 48, 109;
      --dark-blue-800: 1, 37, 93;
      --dark-blue-900: 0, 28, 77;
      --purple-50: 248, 232, 255;
      --purple-100: 237, 200, 254;
      --purple-200: 224, 169, 253;
      --purple-300: 208, 138, 252;
      --purple-400: 191, 107, 251;
      --purple-500: 171, 76, 250;
      --purple-600: 130, 47, 207;
      --purple-700: 92, 25, 163;
      --purple-800: 59, 9, 120;
      --purple-900: 32, 0, 77;
      --cyan-50: 232, 255, 254;
      --cyan-100: 190, 251, 250;
      --cyan-200: 148, 246, 247;
      --cyan-300: 108, 237, 244;
      --cyan-400: 70, 226, 240;
      --cyan-500: 32, 213, 236;
      --cyan-600: 20, 170, 196;
      --cyan-700: 11, 130, 156;
      --cyan-800: 4, 92, 116;
      --cyan-900: 0, 57, 77;
      --light-green-50: 232, 255, 245;
      --light-green-100: 193, 252, 229;
      --light-green-200: 156, 248, 216;
      --light-green-300: 119, 245, 205;
      --light-green-400: 83, 241, 196;
      --light-green-500: 48, 238, 192;
      --light-green-600: 30, 198, 161;
      --light-green-700: 16, 157, 131;
      --light-green-800: 6, 117, 100;
      --light-green-900: 0, 77, 68;
      --orange-red-50: 255, 241, 232;
      --orange-red-100: 255, 213, 189;
      --orange-red-200: 255, 183, 147;
      --orange-red-300: 255, 149, 104;
      --orange-red-400: 255, 113, 62;
      --orange-red-500: 255, 76, 19;
      --orange-red-600: 210, 51, 12;
      --orange-red-700: 166, 33, 6;
      --orange-red-800: 121, 18, 2;
      --orange-red-900: 77, 8, 0;
      --orange-50: 255, 247, 232;
      --orange-100: 255, 230, 191;
      --orange-200: 255, 210, 151;
      --orange-300: 255, 187, 110;
      --orange-400: 255, 162, 70;
      --orange-500: 255, 133, 29;
      --orange-600: 210, 101, 18;
      --orange-700: 166, 72, 9;
      --orange-800: 121, 47, 3;
      --orange-900: 77, 25, 0;
      --gold-50: 255, 252, 232;
      --gold-100: 255, 244, 185;
      --gold-200: 255, 233, 139;
      --gold-300: 254, 219, 93;
      --gold-400: 254, 202, 46;
      --gold-500: 254, 180, 0;
      --gold-600: 210, 143, 0;
      --gold-700: 165, 107, 0;
      --gold-800: 121, 75, 0;
      --gold-900: 77, 45, 0;
      --color-const-line-white40: rgba(var(--white), .4);
      --global-bg-img: none;
      --global-bg-img-thin: none;
      --header-drag-height: 56px;
      --dropdown-top: 50px;
      --navigation-expend-width: 160px;
      --swiper-container-padding-left: 0;
      --navigation-width: 160px;
      --input-linear: linear-gradient(270deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, .06) 18.23%, rgba(255, 255, 255, .06) 51.56%, rgba(255, 255, 255, .06) 82.29%, rgba(255, 255, 255, 0) 100%);
      --bgbg-input: rgba(255, 255, 255, .35);
      --down-input: rgba(255, 255, 255, .3);
      --btn-color: #fff;
      --down-text-color: #fff;
      --color-fill-hover-alpha10: rgba(var(--neutral-100), .1);
      --icon-color: rgba(255, 255, 255, .2);
      --modal-mask1: rgba(0, 0, 0, .85);
      --title-color: #fff;
      --progress-color: #fff;
      --arrow-color: rgba(255, 255, 255, .6);
      --full-bg: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADgAAAAYCAYAAACvKj4oAAAACXBIWXMAABYlAAAWJQFJUiTwAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAANMSURBVHgB3Vi/UxNBFH5hUliIQ5mkolFahzR25A8wM5YRrRNLJ2hNpFWxBXpM6xj+gGCVgszYcjZUJCXDYWv8Pu4tbC67l/MSnCHfzDd7tz/evW/f7tu7ywkwGo2eoSBXZDEwBHu5XO5nHuKeSiTuGyrO5J4DelgUwBquH7DiDViQBQJFgqvg2yXcFxC5odwB8IAy+MS6r4IVyQB1ugi+nNYXelicgSt5h6EtFMuSHqcw2Pa0tcADMND7Ivgc7Eo2/Abr8HGAZ3bTDMjLbGB06PSEQJ3pojpUt5oYhY7D1ldOlO6hR+BH8aPpiSQH78DOuamYEIjGz5IS6njZUX8tTCLhtnjW70sU2UFsWGibAI/0eh1cE8ckqj3znMBhR/Ie56oQeiAZoOPN2A2Jomxgln49NuwSz3vPC90/dLKj0TwGDynG+GRFeQ9sJwXFtURL6kAmgUAVPLHuj6xrCvykdedWfegyRLEQc4nLBriP65L6xUlsgd1pK27WPegCZzSEM9sSLa2c1fZQS0b2yqqnQKejKpKT8UqiiB2qnd2E5HYDr0AYPZF06MccsqNxKpMRrEi07LwR1CXIvowU9zgnipPCfdvW+i0eO/p82grUzlVikrHQkHQIE9pKMp6EzB402fcGPDOtLFpXhiqA7KC9r31ZcKmuqf0KuKk2OaEtY9cr0BibAccynmBEHU7c27ok2ccsdS5xLs1+rA+jyQmr4d4bjLnvQTx4WR8cyG3qNmhquesbS1FWJjVYF/fLBzNpWRIwF4FwjJkx0DReAbenDKm4zIA7YMeyy8IIS9oKXswrgsvGAYikg7aTbGtafRkeJoHH4Bc7IXjA5MKoBpIBS4660HIsLbjXxhzgeH3T+S5RZvtg2jTSv8A99tHzTWLjWZgz+YdkhCuC3LwUyYM1zawVtX+gjvGem35D6955EhZFMtLXk4BxXYmOAPY1xwnb/kj2l47JCOo5timx8y0BRoTZIzzAQ61r+LIxEwnIyWRkeZ4N5Pb9lAIpjhPwOsUy9gMz15L/BF22/7L0p9kT1/K22lp38armRewtZx72WCRGl0v0gp/3skCw/ssMKbAHvliU/zIqbhWsCf+saSX/rFVkcX4bXkj027D3F4q/c73SgmhwAAAAAElFTkSuQmCC);
      --container-bg: rgba(255, 255, 255, .06);
      --slide-container-bg: rgba(255, 255, 255, .2);
      --comment-bg: #292b35;
      --comment-color: rgba(255, 255, 255, .4);
      --color-text-close: rgba(255, 255, 255, .8);
      --pause-popover-bg: #252632;
      --pause-popover-img-url: url(https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/media/bg.02c9180e06227996.png);
      --btn-line: rgba(255, 255, 255, .2);
      --collect-btn-bg: #363741;
      --collect-btn-bg-hover: rgba(255, 255, 255, .25);
      --collect-btn-bg-active: #2b2c34;
      --secondary-bg-color: #3c3e49;
      --secondary-bg-color-hover: #31323a;
      --pause-dialog-bg: #252632;
      --pause-dialog-img-url: url(https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/media/bg_dark.82b5f3b02ed70023.png);
      --pause-dialog-title-text: #fff;
      --pause-dialog-subtitle-text: rgba(255, 255, 255, .34);
      --pause-dialog-subtitle-num: rgba(255, 255, 255, .9);
      --pause-dialog-button-bg-gray: rgba(242, 242, 244, .08);
      --pause-dialog-button-text-gray: rgba(255, 255, 255, .75);
      --pause-dialog-svg-stroke: #fff;
      --floating-screen-wrapper-bg: linear-gradient(180deg, #252632 68.75%, rgba(37, 38, 50, 0) 100%);
      --authorize-bottom-bg-0: linear-gradient(0deg, #252632 42.86%, rgba(37, 38, 50, 0) 100%);
      --semi-transform_scale-none: scale(1, 1);
      --semi-transform_scale-small: scale(1, 1);
      --semi-transform_scale-medium: scale(1, 1);
      --semi-transform_scale-large: scale(1, 1);
      --semi-transform-rotate-none: rotate(0deg);
      --semi-transform_rotate-clockwise90deg: rotate(90deg);
      --semi-transform_rotate-clockwise180deg: rotate(180deg);
      --semi-transform_rotate-clockwise270deg: rotate(270deg);
      --semi-transform_rotate-clockwise360deg: rotate(360deg);
      --semi-transform_rotate-anticlockwise90deg: rotate(-90deg);
      --semi-transform_rotate-anticlockwise180deg: rotate(-180deg);
      --semi-transform_rotate-anticlockwise270deg: rotate(-270deg);
      --semi-transform_rotate-anticlockwise360deg: rotate(-360deg);
      --semi-transition_delay-fast: .18s;
      --semi-transition_delay-none: 0s;
      --semi-transition_delay-slow: 1s;
      --semi-transition_delay-faster: .12s;
      --semi-transition_delay-normal: .6s;
      --semi-transition_delay-slower: 1.2s;
      --semi-transition_delay-fastest: 90ms;
      --semi-transition_delay-slowest: 1.8s;
      --semi-transition_duration-fast: .18s;
      --semi-transition_duration-none: 0s;
      --semi-transition_duration-slow: 1s;
      --semi-transition_duration-faster: .12s;
      --semi-transition_duration-normal: .6s;
      --semi-transition_duration-slower: 1.2s;
      --semi-transition_duration-fastest: 90ms;
      --semi-transition_duration-slowest: 1.8s;
      --semi-transition_function-easeIn: cubic-bezier(.4, 0, 1, 1);
      --semi-transition_function-linear: linear;
      --semi-transition_function-easeOut: cubic-bezier(0, 0, .2, 1);
      --semi-transition_function-easeInOut: cubic-bezier(.4, 0, .2, 1);
      --semi-black: 0, 0, 0;
      --semi-red-0: 112, 9, 3;
      --semi-red-1: 148, 21, 9;
      --semi-red-2: 184, 37, 16;
      --semi-red-3: 219, 56, 26;
      --semi-red-4: 255, 79, 38;
      --semi-red-5: 255, 120, 81;
      --semi-red-6: 255, 158, 125;
      --semi-red-7: 255, 193, 168;
      --semi-red-8: 255, 226, 212;
      --semi-red-9: 255, 244, 238;
      --semi-white: 255, 255, 255;
      --semi-blue-0: 0, 31, 77;
      --semi-blue-1: 3, 53, 120;
      --semi-blue-2: 7, 80, 163;
      --semi-blue-3: 14, 110, 206;
      --semi-blue-4: 22, 142, 249;
      --semi-blue-5: 63, 169, 250;
      --semi-blue-6: 105, 193, 251;
      --semi-blue-7: 147, 214, 253;
      --semi-blue-8: 189, 232, 254;
      --semi-blue-9: 232, 248, 255;
      --semi-cyan-0: 0, 57, 77;
      --semi-cyan-1: 4, 92, 116;
      --semi-cyan-2: 11, 130, 156;
      --semi-cyan-3: 20, 170, 196;
      --semi-cyan-4: 32, 213, 236;
      --semi-cyan-5: 70, 226, 240;
      --semi-cyan-6: 108, 237, 244;
      --semi-cyan-7: 148, 246, 247;
      --semi-cyan-8: 190, 251, 250;
      --semi-cyan-9: 232, 255, 254;
      --semi-gold-0: 77, 45, 0;
      --semi-gold-1: 121, 75, 0;
      --semi-gold-2: 165, 107, 0;
      --semi-gold-3: 210, 143, 0;
      --semi-gold-4: 254, 180, 0;
      --semi-gold-5: 254, 202, 46;
      --semi-gold-6: 254, 219, 93;
      --semi-gold-7: 255, 233, 139;
      --semi-gold-8: 255, 244, 185;
      --semi-gold-9: 255, 252, 232;
      --semi-grey-0: 35, 28, 31;
      --semi-grey-1: 56, 46, 49;
      --semi-grey-2: 76, 65, 68;
      --semi-grey-3: 97, 85, 88;
      --semi-grey-4: 117, 107, 109;
      --semi-grey-5: 146, 136, 138;
      --semi-grey-6: 176, 167, 168;
      --semi-grey-7: 205, 198, 198;
      --semi-grey-8: 234, 230, 230;
      --semi-grey-9: 249, 249, 249;
      --semi-lime-0: 44, 73, 0;
      --semi-lime-1: 68, 109, 0;
      --semi-lime-2: 93, 145, 1;
      --semi-lime-3: 120, 182, 3;
      --semi-lime-4: 148, 218, 6;
      --semi-lime-5: 162, 225, 50;
      --semi-lime-6: 179, 233, 97;
      --semi-lime-7: 200, 240, 147;
      --semi-lime-8: 225, 248, 199;
      --semi-lime-9: 242, 251, 232;
      --semi-pink-0: 101, 3, 37;
      --semi-pink-1: 137, 8, 49;
      --semi-pink-2: 173, 16, 60;
      --semi-pink-3: 208, 25, 70;
      --semi-pink-4: 244, 37, 81;
      --semi-pink-5: 246, 79, 109;
      --semi-pink-6: 248, 122, 140;
      --semi-pink-7: 251, 166, 175;
      --semi-pink-8: 253, 210, 213;
      --semi-pink-9: 254, 237, 238;
      --semi-teal-0: 0, 54, 60;
      --semi-teal-1: 0, 82, 90;
      --semi-teal-2: 1, 111, 119;
      --semi-teal-3: 3, 142, 149;
      --semi-teal-4: 5, 173, 179;
      --semi-teal-5: 43, 192, 194;
      --semi-teal-6: 87, 209, 209;
      --semi-teal-7: 137, 225, 223;
      --semi-teal-8: 193, 240, 238;
      --semi-teal-9: 228, 247, 247;
      --semi-amber-0: 77, 51, 0;
      --semi-amber-1: 120, 85, 3;
      --semi-amber-2: 163, 122, 7;
      --semi-amber-3: 207, 161, 13;
      --semi-amber-4: 250, 206, 21;
      --semi-amber-5: 251, 220, 63;
      --semi-amber-6: 252, 232, 104;
      --semi-amber-7: 253, 242, 147;
      --semi-amber-8: 254, 250, 189;
      --semi-amber-9: 255, 254, 232;
      --semi-brand-0: 77, 0, 25;
      --semi-brand-1: 121, 5, 40;
      --semi-brand-2: 165, 14, 55;
      --semi-brand-3: 210, 27, 70;
      --semi-brand-4: 254, 44, 85;
      --semi-brand-5: 254, 81, 110;
      --semi-brand-6: 254, 119, 137;
      --semi-brand-7: 255, 157, 166;
      --semi-brand-8: 255, 194, 198;
      --semi-brand-9: 255, 232, 233;
      --semi-green-0: 0, 77, 41;
      --semi-green-1: 3, 106, 54;
      --semi-green-2: 7, 135, 66;
      --semi-green-3: 12, 164, 78;
      --semi-green-4: 19, 193, 90;
      --semi-green-5: 54, 205, 109;
      --semi-green-6: 92, 218, 134;
      --semi-green-7: 135, 230, 163;
      --semi-green-8: 181, 243, 198;
      --semi-green-9: 232, 255, 237;
      --semi-indigo-0: 25, 28, 107;
      --semi-indigo-1: 33, 38, 128;
      --semi-indigo-2: 43, 50, 148;
      --semi-indigo-3: 54, 64, 169;
      --semi-indigo-4: 66, 79, 189;
      --semi-indigo-5: 97, 110, 202;
      --semi-indigo-6: 131, 143, 215;
      --semi-indigo-7: 169, 178, 229;
      --semi-indigo-8: 210, 216, 242;
      --semi-indigo-9: 237, 239, 248;
      --semi-orange-0: 77, 25, 0;
      --semi-orange-1: 121, 47, 3;
      --semi-orange-2: 166, 72, 9;
      --semi-orange-3: 210, 101, 18;
      --semi-orange-4: 255, 133, 29;
      --semi-orange-5: 255, 162, 70;
      --semi-orange-6: 255, 187, 110;
      --semi-orange-7: 255, 210, 151;
      --semi-orange-8: 255, 230, 191;
      --semi-orange-9: 255, 247, 232;
      --semi-purple-0: 32, 0, 77;
      --semi-purple-1: 59, 9, 120;
      --semi-purple-2: 92, 25, 163;
      --semi-purple-3: 130, 47, 207;
      --semi-purple-4: 171, 76, 250;
      --semi-purple-5: 191, 107, 251;
      --semi-purple-6: 208, 138, 252;
      --semi-purple-7: 224, 169, 253;
      --semi-purple-8: 237, 200, 254;
      --semi-purple-9: 248, 232, 255;
      --semi-violet-0: 28, 12, 65;
      --semi-violet-1: 48, 22, 101;
      --semi-violet-2: 71, 34, 137;
      --semi-violet-3: 96, 48, 172;
      --semi-violet-4: 125, 64, 208;
      --semi-violet-5: 152, 97, 217;
      --semi-violet-6: 179, 133, 227;
      --semi-violet-7: 205, 171, 236;
      --semi-violet-8: 231, 212, 246;
      --semi-violet-9: 245, 238, 250;
      --semi-yellow-0: 77, 51, 0;
      --semi-yellow-1: 120, 85, 3;
      --semi-yellow-2: 163, 122, 7;
      --semi-yellow-3: 207, 161, 13;
      --semi-yellow-4: 250, 206, 21;
      --semi-yellow-5: 251, 220, 63;
      --semi-yellow-6: 252, 232, 104;
      --semi-yellow-7: 253, 242, 147;
      --semi-yellow-8: 254, 250, 189;
      --semi-yellow-9: 255, 254, 232;
      --semi-neutral-0: 37, 38, 50;
      --semi-neutral-1: 51, 52, 63;
      --semi-neutral-2: 65, 66, 76;
      --semi-neutral-3: 78, 79, 89;
      --semi-neutral-4: 92, 93, 102;
      --semi-neutral-5: 146, 147, 153;
      --semi-neutral-6: 201, 201, 204;
      --semi-neutral-7: 228, 228, 230;
      --semi-neutral-8: 242, 242, 244;
      --semi-neutral-9: 249, 249, 250;
      --semi-dark-blue-0: 0, 28, 77;
      --semi-dark-blue-1: 1, 37, 93;
      --semi-dark-blue-2: 2, 48, 109;
      --semi-dark-blue-3: 3, 60, 125;
      --semi-dark-blue-4: 4, 73, 141;
      --semi-dark-blue-5: 34, 103, 164;
      --semi-dark-blue-6: 71, 137, 187;
      --semi-dark-blue-7: 117, 172, 209;
      --semi-dark-blue-8: 170, 210, 232;
      --semi-dark-blue-9: 232, 247, 255;
      --semi-light-blue-0: 0, 55, 106;
      --semi-light-blue-1: 0, 76, 142;
      --semi-light-blue-2: 0, 98, 178;
      --semi-light-blue-3: 0, 121, 213;
      --semi-light-blue-4: 6, 148, 249;
      --semi-light-blue-5: 55, 172, 250;
      --semi-light-blue-6: 104, 195, 251;
      --semi-light-blue-7: 154, 217, 253;
      --semi-light-blue-8: 204, 237, 254;
      --semi-light-blue-9: 235, 248, 254;
      --semi-orange-red-0: 77, 8, 0;
      --semi-orange-red-1: 121, 18, 2;
      --semi-orange-red-2: 166, 33, 6;
      --semi-orange-red-3: 210, 51, 12;
      --semi-orange-red-4: 255, 76, 19;
      --semi-orange-red-5: 255, 113, 62;
      --semi-orange-red-6: 255, 149, 104;
      --semi-orange-red-7: 255, 183, 147;
      --semi-orange-red-8: 255, 213, 189;
      --semi-orange-red-9: 255, 241, 232;
      --semi-light-green-0: 0, 77, 68;
      --semi-light-green-1: 6, 117, 100;
      --semi-light-green-2: 16, 157, 131;
      --semi-light-green-3: 30, 198, 161;
      --semi-light-green-4: 48, 238, 192;
      --semi-light-green-5: 83, 241, 196;
      --semi-light-green-6: 119, 245, 205;
      --semi-light-green-7: 156, 248, 216;
      --semi-light-green-8: 193, 252, 229;
      --semi-light-green-9: 232, 255, 245;
      --semi-color-bg-0: #161823;
      --semi-color-bg-1: rgba(var(--semi-neutral-0), 1);
      --semi-color-bg-2: rgba(var(--semi-neutral-1), 1);
      --semi-color-bg-3: rgba(var(--semi-neutral-2), 1);
      --semi-color-bg-4: #4f5159;
      --semi-color-bg-nav: #060716;
      --semi-color-info: rgba(var(--semi-blue-5), 1);
      --semi-color-link: rgba(var(--semi-blue-5), 1);
      --semi-color-nav-bg: #232429;
      --semi-color-bg-toast: rgba(var(--semi-neutral-1), 1);
      --semi-color-black: rgba(var(--semi-black), 1);
      --semi-color-data-0: #1664ff;
      --semi-color-data-1: #b2cfff;
      --semi-color-data-2: #1ac6ff;
      --semi-color-data-3: #94efff;
      --semi-color-data-4: #ff8a00;
      --semi-color-data-5: #ffce7a;
      --semi-color-data-6: #3cc780;
      --semi-color-data-7: #b9edcd;
      --semi-color-data-8: #7442d4;
      --semi-color-data-9: #ddc5fa;
      --semi-color-fill-0: rgba(var(--semi-white), .05);
      --semi-color-fill-1: rgba(var(--semi-white), .09);
      --semi-color-fill-2: rgba(var(--semi-white), .13);
      --semi-color-text-0: rgba(var(--semi-grey-9), 1);
      --semi-color-text-1: rgba(var(--semi-grey-9), .8);
      --semi-color-text-2: rgba(var(--semi-grey-9), .6);
      --semi-color-text-3: rgba(var(--semi-grey-9), .35);
      --semi-color-white: #e4e7f5;
      --semi-color-data-10: #ffc400;
      --semi-color-data-11: #fae878;
      --semi-color-data-12: #304d77;
      --semi-color-data-13: #8b959e;
      --semi-color-data-14: #b48deb;
      --semi-color-data-15: #efe3ff;
      --semi-color-data-16: #009488;
      --semi-color-data-17: #59baa8;
      --semi-color-data-18: #ff7dda;
      --semi-color-data-19: #ffcfee;
      --semi-color-line-l1: rgba(255, 255, 255, .02);
      --semi-color-line-l2: rgba(255, 255, 255, .16);
      --semi-color-line-l3: rgba(255, 255, 255, .04);
      --semi-color-mask-m1: rgba(0, 0, 0, .8);
      --semi-color-mask-m2: rgba(0, 0, 0, .2);
      --semi-color-mask-m3: rgba(0, 0, 0, .85);
      --semi-color-text-t0: #fff;
      --semi-color-text-t1: rgba(255, 255, 255, .9);
      --semi-color-text-t2: rgba(255, 255, 255, .75);
      --semi-color-text-t3: rgba(255, 255, 255, .5);
      --semi-color-text-t4: rgba(255, 255, 255, .34);
      --semi-color-text-t5: rgba(255, 255, 255, .34);
      --semi-color-border: rgba(var(--semi-white), .08);
      --semi-color-danger: rgba(var(--semi-red-5), 1);
      --semi-color-fill-tag: rgba(var(--semi-brand-4), .12);
      --semi-color-shadow: rgba(var(--semi-black), .04);
      --semi-color-bg-b1-white: rgba(var(--semi-neutral-0), 1);
      --semi-color-bg-b2-white: rgba(var(--semi-neutral-1), 1);
      --semi-color-bg-b3-white: rgba(var(--semi-neutral-2), 1);
      --semi-color-link-blue: rgba(var(--semi-dark-blue-4), 1);
      --semi-color-default: rgba(var(--semi-grey-0), 1);
      --semi-color-fill-hover: rgba(var(--semi-neutral-8), .08);
      --semi-color-fill-press: rgba(var(--semi-neutral-8), .12);
      --semi-color-info-hover: rgba(var(--semi-blue-6), 1);
      --semi-color-link-hover: rgba(var(--semi-blue-6), 1);
      --semi-color-primary: rgba(var(--semi-brand-4), 1);
      --semi-color-success: rgba(var(--semi-green-5), 1);
      --semi-color-warning: rgba(var(--semi-orange-5), 1);
      --semi-color-info-active: rgba(var(--semi-blue-7), 1);
      --semi-color-link-active: rgba(var(--semi-blue-7), 1);
      --semi-color-link-yellow: rgba(var(--semi-yellow-4), 1);
      --semi-color-link-visited: rgba(var(--semi-blue-5), 1);
      --semi-color-tertiary: rgba(255, 255, 255, 0);
      --semi-color-fill-tag-grey: rgba(255, 255, 255, .15);
      --semi-color-focus-border: rgba(var(--semi-brand-5), 1);
      --semi-color-info-disabled: rgba(var(--semi-blue-2), 1);
      --semi-color-overlay-bg: rgba(22, 22, 26, .6);
      --semi-color-danger-hover: rgba(var(--semi-red-6), 1);
      --semi-color-highlight: rgba(var(--semi-white), 1);
      --semi-color-secondary: rgba(var(--semi-neutral-8), .08);
      --semi-color-danger-active: rgba(var(--semi-red-7), 1);
      --semi-color-disabled-bg: rgba(var(--semi-grey-1), 1);
      --semi-color-default-hover: rgba(var(--semi-grey-1), 1);
      --semi-color-primary-hover: rgba(var(--semi-brand-3), 1);
      --semi-color-success-hover: rgba(var(--semi-green-6), 1);
      --semi-color-warning-hover: rgba(var(--semi-orange-6), 1);
      --semi-color-default-active: rgba(var(--semi-grey-2), 1);
      --semi-color-disabled-fill: rgba(var(--semi-grey-8), .04);
      --semi-color-disabled-text: rgba(var(--semi-grey-9), .35);
      --semi-color-highlight-bg: rgba(var(--semi-yellow-2), 1);
      --semi-color-primary-active: rgba(var(--semi-brand-2), 1);
      --semi-color-success-active: rgba(var(--semi-green-7), 1);
      --semi-color-warning-active: rgba(var(--semi-orange-7), 1);
      --semi-color-tertiary-hover: rgba(255, 255, 255, .04);
      --semi-color-disabled-border: rgba(var(--semi-grey-1), 1);
      --semi-color-primary-disabled: rgba(var(--semi-brand-4), .34);
      --semi-color-semantic-danger: rgba(var(--semi-orange-red-4), 1);
      --semi-color-success-disabled: rgba(var(--semi-green-2), 1);
      --semi-color-tertiary-active: rgba(255, 255, 255, .08);
      --semi-color-secondary-hover: rgba(var(--semi-neutral-8), .12);
      --semi-color-semantic-success: rgba(var(--semi-green-4), 1);
      --semi-color-semantic-warning: rgba(var(--semi-orange-4), 1);
      --semi-color-secondary-active: rgba(var(--semi-neutral-8), .16);
      --semi-color-tertiary-disabled: rgba(255, 255, 255, 0);
      --semi-color-info-light-hover: rgba(var(--semi-blue-5), .3);
      --semi-color-info-light-active: rgba(var(--semi-blue-5), .4);
      --semi-color-secondary-disabled: rgba(var(--semi-neutral-8), .04);
      --semi-color-info-light-default: rgba(var(--semi-blue-5), .2);
      --semi-color-danger-light-hover: rgba(var(--semi-red-5), .3);
      --semi-color-danger-light-active: rgba(var(--semi-red-5), .4);
      --semi-color-danger-light-default: rgba(var(--semi-red-5), .2);
      --semi-color-primary-light-hover: rgba(var(--semi-brand-5), .3);
      --semi-color-success-light-hover: rgba(var(--semi-green-5), .3);
      --semi-color-warning-light-hover: rgba(var(--semi-orange-5), .3);
      --semi-color-primary-light-active: rgba(var(--semi-brand-5), .4);
      --semi-color-success-light-active: rgba(var(--semi-green-5), .4);
      --semi-color-warning-light-active: rgba(var(--semi-orange-5), .4);
      --semi-color-primary-light-default: rgba(var(--semi-brand-5), .2);
      --semi-color-success-light-default: rgba(var(--semi-green-5), .2);
      --semi-color-tertiary-light-hover: rgba(var(--semi-grey-5), .3);
      --semi-color-warning-light-default: rgba(var(--semi-orange-5), .2);
      --semi-color-tertiary-light-active: rgba(var(--semi-grey-5), .4);
      --semi-color-secondary-light-hover: rgba(var(--semi-blue-5), .3);
      --semi-color-tertiary-light-default: rgba(var(--semi-grey-5), .2);
      --semi-color-secondary-light-active: rgba(var(--semi-blue-5), .4);
      --semi-color-secondary-light-default: rgba(var(--semi-blue-5), .2);
      -webkit-font-smoothing: antialiased;
      --semi-shadow-elevated: 0px 0px 1px 0px rgba(0, 0, 0, .3), 0px 4px 14px 0px rgba(0, 0, 0, .1);
      --semi-shadow-0: 0px 0px 24px 0px rgba(0, 0, 0, .1);
      --semi-shadow-1: 0px 0px 24px 0px rgba(0, 0, 0, .12);
      --semi-shadow-2: 0px 2px 4px 0px rgba(0, 0, 0, .14), 0px 0px 1px 0px rgba(0, 0, 0, .16);
      --semi-shadow-s1: 0px 0px 24px 0px rgba(0, 0, 0, .4);
      --semi-shadow-knob: 0px 4px 6px 0px rgba(0, 0, 0, .1), 0px 0px 1px 0px rgba(0, 0, 0, .3);
      --semi-border-radius-full: 9999px;
      --semi-border-radius-large: 12px;
      --semi-border-radius-small: 3px;
      --semi-border-radius-circle: 50%;
      --semi-border-radius-medium: 6px;
      --semi-border-radius-extra-small: 3px;
      --danmaku-img-height: 20px;
      --header-height: 56px;
      --small-bg-logo: rgba(255, 255, 255, .8);
      --small-bg-color: #20212c;
      --big-bg-logo: rgba(255, 255, 255, .5);
      --big-bg-color: linear-gradient(0deg, rgba(0, 0, 0, .4), rgba(0, 0, 0, .4)), linear-gradient(270deg, #181722 50%, #31151c 88.73%), #3d3f4a;
      --people-icon-circle: rgba(255, 255, 255, .05);
      --color-primary: #fe2c55;
      --color-primary-hover: rgba(var(--primary-600), 1);
      --color-primary-active: rgba(var(--primary-700), 1);
      --color-primary-disable: rgba(var(--primary-100), .4);
      --color-primary-default: rgba(var(--primary-500), 1);
      --color-secondary-hover: rgba(var(--neutral-100), .12);
      --color-secondary-active: rgba(var(--neutral-100), .16);
      --color-secondary-disable: rgba(var(--neutral-100), .04);
      --color-tertiary-default: rgba(var(--white), 0);
      --color-tertiary-hover: rgba(var(--white), .04);
      --color-tertiary-active: rgba(var(--white), .08);
      --color-tertiary-disable: rgba(var(--white), 0);
      --color-bg-b0: rgba(var(--neutral-950), 1);
      --color-bg-b1: rgba(var(--neutral-900), 1);
      --color-bg-b2: rgba(var(--neutral-800), 1);
      --color-bg-b3: rgba(var(--neutral-700), 1);
      --color-bg-nav: rgba(var(--neutral-1000), 1);
      --color-bg-toast: rgba(var(--neutral-800), 1);
      --color-bg-b1-white: rgba(var(--neutral-900), 1);
      --color-bg-b2-white: rgba(var(--neutral-800), 1);
      --color-bg-b3-white: rgba(var(--neutral-700), 1);
      --color-fill-hover: rgba(var(--neutral-100), .08);
      --color-fill-press: rgba(var(--neutral-100), .12);
      --color-fill-tag: rgba(var(--primary-500), .12);
      --color-fill-tag-grey: rgba(var(--white), .15);
      --color-fill-live: linear-gradient(131.17deg, #ff1764 0%, #ed3495 94.15%);
      --color-fill-hot: linear-gradient(268.09deg, #f01b5b 6.38%, #ff5a44 59.9%, #ff9113 91.68%);
      --color-text-t0: rgba(var(--white), 1);
      --color-text-t1: rgba(var(--white), .9);
      --color-text-t2: rgba(var(--white), .75);
      --color-text-t3: rgba(var(--white), .6);
      --color-text-t4: rgba(var(--white), .34);
      --color-text-t5: rgba(var(--white), .34);
      --color-text-t3-im: rgba(var(--white), .3);
      --color-text-live: #8ce7ff;
      --color-action-text: rgba(var(--white), .9);
      --color-line-l1: rgba(var(--white), .2);
      --color-line-l2: rgba(var(--white), .16);
      --color-mask-m1: rgba(var(--black), .9);
      --color-mask-m2: rgba(var(--black), .2);
      --color-mask-m3: rgba(var(--black), .85);
      --color-link-yellow: rgba(var(--yellow-500), 1);
      --color-link-blue: rgba(var(--dark-blur-500), 1);
      --color-semantic-success: rgba(var(--green-500), 1);
      --color-semantic-danger: rgba(var(--orange-red-500), 1);
      --color-semantic-warning: rgba(var(--orange-500), 1);
      --color-const-text-white: rgba(var(--white), 1);
      --color-const-text-black: rgba(var(--black), 1);
      --color-const-text-primary: rgba(var(--neutral-950), 1);
      --color-const-text-white90: rgba(var(--white), .9);
      --color-const-text-white75: rgba(var(--white), .75);
      --color-const-text-white60: rgba(var(--white), .6);
      --color-const-text-white34: rgba(var(--white), .34);
      --color-const-bg-white: rgba(var(--white), 1);
      --color-const-bg-white30: rgba(var(--white), .3);
      --color-const-line-white: rgba(var(--white), 1);
      --color-const-line-white4: rgba(var(--white), .04);
      --color-const-line-white8: rgba(var(--white), .08);
      --color-const-line-white12: rgba(var(--white), .12);
      --color-shadow1: rgba(0, 0, 0, .6);
      --color-shadow2: rgba(0, 0, 0, .9);
      --shadow-1: 0 0 24px rgba(0, 0, 0, .4);
      --shadow-2: 0 0 24px rgba(0, 0, 0, .7);
      --mask3: rgba(0, 0, 0, .6);
      --color-page-none-bg: rgba(22, 23, 34, 0);
      --color-logo: #fff;
      --xg-logo-url: url(//p-pc-weboff.byteimg.com/tos-cn-i-9r5gewecjs/xg-logo-light.svg) no-repeat;
      --logo-url: url(https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/media/logo-horizont-dark.68c22817059ee9a7.svg) no-repeat;
      --logo-small-url: url(https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/media/logo-horizontal-small-dark.04fa81ed0b1d6d5e.svg) no-repeat;
      --logo-transparent-url: url(https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/media/logo-horizont-dark.68c22817059ee9a7.svg) no-repeat;
      --icon-close: url(//p3-pc-weboff.byteimg.com/tos-cn-i-9r5gewecjs/icon-close-dark.svg);
      --color-xigua-tab-bg: rgba(255, 255, 255, .08);
      --color-xigua-categoryTab-color: rgba(255, 255, 255, .75);
      --color-xigua-tab-color: rgba(255, 255, 255, .75);
      --color-bg-rs: #292b35;
      --color-primary-disabled: rgba(var(--primary-100), .4);
      --color-success: rgba(var(--green-500), 1);
      --color-danger: rgba(var(--orange-red-500), 1);
      --color-warning: rgba(var(--orange-500), 1);
      --overlay-bg: rgba(var(--neutral-100), .08);
      --overlay-bg-hover: rgba(var(--neutral-100), .12);
      --overlay-bg-active: rgba(var(--neutral-100), .16);
      --overlay-bg-disabled: rgba(var(--neutral-100), .04);
      --color-text-0: rgba(var(--white), .9);
      --color-text-1: rgba(var(--white), .75);
      --color-text-2: rgba(var(--white), .5);
      --color-text-3: rgba(var(--white), .34);
      --color-text-4: rgba(var(--white), .34);
      --color-text-0-hover: rgba(var(--white), 1);
      --color-border: rgba(var(--white), .2);
      --mask1: rgba(var(--black), .9);
      --mask2: rgba(var(--black), .9);
      --mask-video: rgba(var(--black), .2);
      --color-card-border: rgba(var(--white), .16);
      --color-bg-0: rgba(var(--neutral-900), 1);
      --color-bg-1: rgba(var(--neutral-800), 1);
      --color-bg-2: rgba(var(--neutral-700), 1);
      --color-bg-3: rgba(var(--neutral-700), 1);
      --color-navigation-bg: rgba(var(--neutral-1000), 1);
      --color-page-bg: rgba(var(--neutral-950), 1);
      --color-anti-white: rgba(var(--white), 1);
      --color-bg-panel-drawer: rgba(var(--neutral-800), 1);
      --color-bg-skeleton-stroke: rgba(var(--white), .04);
      --card-bg-0: rgba(var(--neutral-900), 1);
      --card-bg-0-hover: rgba(var(--neutral-800), 1);
      --color-bg-guide: #1d1e2b;
      --linear-gradient-bg-1: linear-gradient(90deg, rgba(252, 252, 252, .06) 0%, rgba(246, 246, 246, 0) 100%);
      --linear-gradient-bg-top: linear-gradient(90deg, #323f5a, rgba(50, 63, 90, 0) 100%);
      --linear-gradient-bg-num: linear-gradient(90deg, #403a3a, rgba(64, 58, 58, 0) 100%);
      --gift-color-text-0: rgba(255, 255, 255, .7);
      --gift-color-text-1: rgba(255, 255, 255, .7);
      --gift-color-text-2: rgba(255, 255, 255, .9);
      --gift-color-text-3: rgba(255, 255, 255, .9);
      --gift-color-text-4: rgba(255, 255, 255, .4);
      --gift-color-text-5: rgba(255, 255, 255, .8);
      --gift-color-active-text-0: rgba(255, 255, 255, .9);
      --gift-color-bg-0: rgba(255, 255, 255, .03);
      --gift-color-bg-1: #252632;
      --gift-color-bg-2: #161722;
      --gift-color-bg-3: #292b35;
      --gift-color-bg-4: #252632;
      --gift-color-hover-bg-0: rgba(255, 255, 255, .06);
      --gift-color-hover-bg-1: #2e2f3b;
      --gift-color-active-bg-0: rgba(255, 255, 255, .08);
      --gift-color-shadow-0: 0 0 24px rgba(0, 0, 0, .4);
      --gift-color-border-0: rgba(255, 255, 255, .03);
      --gift-color-border-1: rgba(255, 255, 255, .05);
      --gift-icon-arrow: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABMAAAAMBAMAAABy/puxAAAAJFBMVEUAAAD///////////////////////////////////////////+0CY3pAAAAC3RSTlMA3yCAYK9fv1AwENwrlG0AAABOSURBVAjXYwABJhABYUkLwZiKuzcqwAR37xaCCe4GCkMFtwOFoYIG1kBhsOBmBmagMESQgQEovABIbGZgAAk7MHSDBEHCExhYwkAsEAUA26MbgoPkvqEAAAAASUVORK5CYII=);
      --color-secondary-default: #363741;
      --name-list-text-0: rgba(255, 255, 255, .9);
      --name-list-text-1: rgba(255, 255, 255, .5);
      --name-list-text-2: rgba(255, 255, 255, .5);
      --name-list-text-3: rgba(255, 255, 255, .5);
      --name-list-tip-bg: rgba(255, 255, 255, .06);
      --name-list-item-bottom-filter: drop-shadow(0 0 8px #000);
      --name-list-border: rgba(255, 255, 255, .12);
      --audience-color-text-0: rgba(255, 255, 255, .9);
      --audience-color-text-1: rgba(255, 255, 255, .5);
      --audience-color-text-2: #fff;
      --audience-color-text-3: rgba(255, 255, 255, .7);
      --audience-color-bg-0: #252632;
      --audience-color-bg-1: #252632;
      --audience-color-hover-bg-0: #2e2f3b;
      --audience-color-border-0: rgba(255, 255, 255, .03);
      --audience-color-box-shadow-0: rgba(0, 0, 0, .12);
      --audience-color-box-shadow-1: rgba(0, 0, 0, .4);
      --audience-icon-audience: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAMAAABEpIrGAAAANlBMVEUAAAD////////////////////////////////////////////////////////////////////xY8b8AAAAEnRSTlMA5VYdcsiPRznXDoBkK6y6ZZ629D8TAAAAzUlEQVQ4y82R2xLCIAxEEyCEW6v+/88KDWBB6owvjudpGbZJ2YV/IhiPNwWXaMKCldPmYMaicC/X2Uw8DcCKz9ofahzC2NBt2D4Y1MlAVV1MCOBXhuCxD95FEQwkFFxfZ2DEHG9IRUZJZMZFa7RIjpa/bsIl+9j3mJz0Ygzrc47RY4PKnq2cX9XdcYBUdojStacZUx+FXoPIGW7JkfT4BvXvGBKucOBEWLC4IoH+bDDNECX4xV/qYdcMBXC9UrW433JUKhMkaFYjHOCnPAExUAVbheDzcwAAAABJRU5ErkJggg==);
      --audience-icon-rule: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABwAAAAcCAYAAAByDd+UAAAACXBIWXMAABYlAAAWJQFJUiTwAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAIVSURBVHgB3ZahcsMwDECV3UBhYKBhYWCh4eDgYOE+qXBwMDAwMLCw0DCwMKyTFmmVFTvJCqs7nbdY1rNlySrAs0ux1fB2u5U47FFp3PHnEXVADUVRXLf4WQUiyOHgUd2KaUA9I/gMjwARRKf4MCA6EZ2ETrVjdWYpAbvciYsMjMJ2hCl8svseptCNxpaGGqYoiD3BvlLQYgOsxYU9rAiDPatAT3aDKeA775ik0XeCczXPOf5Eoe3FRp32necvOPet/b8YWK1gnYF5duTUkoq+8RygPQ20puX5PSddGqhgV1zcKRgt8vxvQG1YB/7mxTFDe7YDtS4G8t05OR3EslcboWSQ9D/BlLnaRkTu3bHvGKhgkKglKfQB5hKMjf4+Wt+vyqAyDrR0vNhma6nW/WUjhRVPJTVbKZvohDu7UDmgULa6rkz5pDZDMhjfs6RJAq1kajX1stgwR0ABVVxPORgNXsGahfdzFjUNlB3qbpBzIuXTrjzWjschBbwohw6WpWO9pCbViyMSZkC+A5k4LIR1ZLu1HugFpu1s0nQ8ugUoFfiR1D5bJIk7jkIeAXEnAe5hekOtE9Ay87dtVb8we8epbkF3+KmcdazyTsojX5r3loYDb5Qk2RO3NuArQ88GTIMk2QHuyba9ARuohzjbSAJMiUNawbyM6Eoa23hXgQpsm25OAkw9NCwZ/fdnooPpVA//THx++QGdpO/Awgu2UwAAAABJRU5ErkJggg==);
      --audience-icon-rank: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAYAAABzenr0AAAACXBIWXMAABYlAAAWJQFJUiTwAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAC0SURBVHgB7ZWxDYQwDEW/r6KkvDEY5Ua5MRiHURiDkpIuxFIoQICdxKJAfpKFkCJ9E/9vAMdxnExCCE2sFkZQzuEo3MXHL732RLSgko/24EGcaWCAqoET8SF+/QwDxBGciI+pNMxSoySIs9n+qOPWK9IIqk0GwSuaEfAtlMZuskjKu9GMgGf4RRmeAubRFHSpNnhjjlUNaLlY1+LGVP+MBPG2RNysAey9ohY3hW8hRdZxnCxWpJBIOYxQR9YAAAAASUVORK5CYII=);
      --pk-color-text-0: rgba(255, 255, 255, .9);
      --pk-color-text-1: rgba(255, 255, 255, .34);
      --pk-color-text-2: rgba(255, 255, 255, .5);
      --pk-color-text-3: rgba(255, 255, 255, .25);
      --pk-color-text-4: rgba(255, 255, 255, .5);
      --pk-color-bg-0: #252632;
      --pk-color-bg-1: #161823;
      --pk-color-bg-2: rgba(255, 255, 255, .03);
      --pk-color-bg-3: rgba(255, 255, 255, .1);
      --pk-color-hover-bg-0: #2e2f3b;
      --pk-color-border-0: rgba(0, 0, 0, .5);
      --pk-color-box-shadow-0: transparent;
      --pk-icon-tip: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACgAAAAoCAMAAAC7IEhfAAAAOVBMVEUAAAD///////////////////////////////////////////////////////////////////////8KOjVvAAAAEnRSTlMA3yDvgF+/kHAQQDCwb1Cfz6DjqcXtAAABdElEQVQ4y42V65qEIAiGw4TMPMx4/xe7Wi54ap/lzyS9wdenQ9sYF3qtfbi2v+L0tKcaO+H5hulKMRvVivMPBu7Q+nDwLMyEKSo3yCtO4M2GkStZsH2yoLjgjlkOLrhdyr0HZe7dOI981Ym2R6SIStqnZKSx5o2haiJnTG73WP9NCVgtey7v9lvnzPewSe7a2ttD+6ullsSmYEj1oastSY9KagoeKX2eq09KrlFJ+Sd3Vs2zjq+IhefedxOQw2itYrFxa5RfRZabTT5Su82uLAyrHrhPtzSbZm8lYuFOWRdGwC6fvpUTcG4dCscrbo3yMiIdzjETOnvYa3ZG7GHDJQjA84IN5518j6KOeCfbvItq7Iz1mNnhpWEouJ/VJRhcFNWy7aVkZ6VN04Og+Ly1zUM8VK/E/OPveuV21A+AsOLszo2ZTHp5LIUTEnAoB8yNYw9QccLfGZpnqYF5kO7LzVXfcTTr1ymO7bD3jK2NC+XzgZOtP+ECGrQ3nkP/AAAAAElFTkSuQmCC);
      --pk-icon-tip-bottom: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABgAAAAYBAMAAAASWSDLAAAAMFBMVEUAAAD///////////////////////////////////////////////////////////87TQQwAAAAEHRSTlMAgHB4EGhYMAhIQBhQOCggRESMTwAAALxJREFUGNNjwAs4rimKpsM4jwVNgwXVIWxOwfkMDHsEF4A5C1VApJMkiGQXcgBRLIoPgCSTCAPHYtEHDI4WQE7hAQY2QUFpBk5ZICdxAwOzCI8UA78YkBPMwMD9oU2cgcEIyBEFYm5FoMGBUA6TLAOEowziKAAJU5ABHyAO4QYZcHECRIZHHMhpFgFiDQYGR5BSPqBzWBqAzikAKZ4IcagUWCeX4GkGhp+CEyDmFIE8ZwfzalmgUG4D3pABAJq1HkN380+IAAAAAElFTkSuQmCC);
      --pk-icon-back: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAdBAMAAABRQ/GMAAAAGFBMVEUAAAD///////////////////////////8jfp1fAAAACHRSTlMA5VZz18hlR1bXp+0AAAA6SURBVBjTY0ADbC5QhqEghGYWFIQJCMIEhGACCmQKsMEEWKECDCwwBhNMikGRukIMMCEGqBCMwR4KAP2SCAMYevwsAAAAAElFTkSuQmCC);
      --pk-img-empty: url(data:image/png;base64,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);
      --pk-img-bg-team-left: url(data:image/png;base64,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);
      --pk-img-bg-team-right: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAZAAAADeAgMAAABu9L73AAAADFBMVEUAAAD///////////84wDuoAAAABHRSTlMABQkL80jGsAAAGcpJREFUeNqMWkGq60YQtJIJWWSREUibbHKEHCESjPYWaAT6ewnsS+QUEkh7GSSDvbfBvo8N9t4GO1UyJE8zSSbt/yGrFD3VXV3d+gszfnm+n6/bOI6Hcbcbv0bZ5ZX+11BiIeXif8b5/X5eT4fbdrsd59F1gy6qokWUtYmRJpm/iGLf9xfKifHj+/4GzHnc4TeLZlyNfV3Xbal1MwMIsjTMdOQrIZSSkfQ8B8jPgDi97q/xgt8s2m7oi7aqKt0UurBz8b1FIn1fIKHIAfLr+w1SLscDIIxMhk1e6x6PVZgAidZZGvhCiogIwvVcvyMTJHLebR8mSjt0oKSqSo1EmnyGEiY6VDKWIhYekBzxB0Heh6uJsMHfNQhpirqpCsAYvKtEi0B4yEWxxtwg99N5Kt+tkUnfl0VZFYWuy7o2GVEhKFdRLBbuTN6M63E/jieTlX5Y52XbN2Wd5yYpUmdJDNKllIqcuEFep/PluL3YzzUWeZmDDrBiZhKGermUSsWCffLfNewBA41yOFh5jNW4WpVtU7YlyreekZKwWZapUL4n0Pa+I5Hv3ozzdf84GRhMZFO2jCYvcuO5kmWqMx+sgPmIifwXL9+/p9giETOVTbce8woV3BSlLr+qWMa/abaMlFAgRkTyv2n5EYzwxaiQpnYN38qyKlnEJEV/SSbNdBhnmUIIJOEi/qc3Y78fL4fjwQCpWyRRAAhZmO+11Pxf+54nFf5DeE7pIsoRUm9xMnwD6S3EsSrqOtflFwXWmQiUinxgAGgROUHO7/MNAmly0pVdrzd5VVYUx2JWXmGqU8/zfSkWZMSpjxTI2+V0PZkzqwf3lW5BOZ7MaMcsjcNAQrmA40nPQcpvb8bpcT8Y44QoXd+zfNuGEOXXgaW1Sn8IEh/tHi88twgzHs/r9j5akbffKMMlurEtZq2I5wpQwiJe+NIX8f/Rx9fzfRm3NxNjgsjRKtqKDOksAxEvFdj/PxN+iguHlkF9V9XgBEMe/ahLc8R7eqGUJyEpUsbCqY93OIk9AMwYmmooUFw5S8tUyFj76QLtjirGazn1kS1/eNsN36/HIWebFEUNjFkuSbD04qUvFAcwmZf/AwRaP96OlqwMqw37vaGNaL5SEgZa/ZAIESMT+C8hXCJMmPF4Gu3YNOCkpSfChPyKwT9iGcSRAoRT6SnCU8+fxsPB1mGULkoYnZLPSP/YlUygCVUMvVee0SuWCH9QHoejRcpmvSkaXbctO7H+2igZW15HRJARGZGRS4RRxruL1e9EaesaFVwjkXqWS/gxLDHGied9RMUtwq/n1eZkVdVjRd8F6dLGlE9CDdoDn/UVQSPjhfxvfZxQLla/D0PXjBqMlHWT0xV94YTJkIrPYHTZFYJM5u4En2rD9BUoKVFgujVUWCe+8GIpfUmld4swVfj53O1eo41S0NZrWjszgkTFUsW0qWx56RTh9233OJjMo99XA9S3IikYi5bpDgQoiRQtvRAOEWY8b6fRJGVgnzRoxp4lXJqZLLNALqTCzFoI+f9E+PG4jxZMOaDhG5Qv5q+5PSRZJoUfxKCEDR9FLidM6m/7eb936+nJNuh2Aliu/ocsDmBTQg8e0i3Ck9KfTtfteLjNUGDuNmPd0N3BqdYWKWGa+j4I94WMPac+Eua82/+DSd18+6bZjA102Fy1Ysr8En2yoOF2grAVD7vddXucm65hHMq8YpdAgs1EQj9TXiSQhlJA8Zwi/Hofn+9xa5u7biyLHg+mQb61xiehFEoBxb1ff4LrHKbWZQaBRtFQ4LLFyILvKr42fJYCZhH5k+2KhXQ7YRB/Px9NS481aNVhO+HgIsBs/IYJCkwItImAQGJ3cInwEx3/xuprm7uh6oumhBDDDOt8NraUDjh8xUfqo8ipj8/7/bo3QdgpSKQvirZHk9iR/hAjC/W/9fG1f55N0tGMq3WrSbtuMOIb03iheDFNBCeKhLK49PH+Pl0uz/FiL/K6XYGV1lxOdBikqY5VvKBECqiX2wkzdpftHGIYu3Yoi284EuUV1yxza/STiIsWd0Zv4RZhumHbqnBxwAq/qipUcDt/Kp3A2Cci8ibaHUvQX4mcbuNpTnw3rjYjDBEOH8wEfVJ8RQm18BMeopTnA8P7HyDH6+U8XudDESW8KYaKVzUImDl86ep/EL7nMwm3CE9m5fm4AMMkfr2C6Wo/lrssjReTqN4AkxFTPvaEQx8Zl8v2crNMUTeMBXdsRGHdPVKVcWuUAcvXbVKnOLC4LGXhit2UOfzjzHdl3LP0MmV1oR0XMEXSrY/P6+5iuFTQvhl6LHKcJ6XOv9KOP6AlhqTwyulPm4PbCT/f9+24M2C6sWZNoX6xA1lHIi1DJOL73mfF9pwmlTjj1XiwARO+6XU7ee7SVGGt/WD5uXJiBivhcsLsktf2NV8Z0fA4C+OoQhHmU9kiufQXwpfUFUC4nfD9+cSVyEoEONOwAhQXU2OcIAOkgdfiRVV6DhF+nd/PI8bizkIZcEdnfACMIR9msHaeZHURwq2PXLHN/ZoXiY5dgpHFHdtkPg0C1paieoF64dBHJHMA7TdbIEtdNJOptyILM5VFUuLFKI/CaVIZV/TJ1/cauk03DJu2L5lJocsv1+c0CaDDUSzRKMgFSux2wiR+zyax3ivXWBrzEpk0ZiKJDn8QixiZfAZw5BJhYu0f14ONsinwWA0a0hxZIdoeJ0iZej4bMXKKMBv+9qBNnXOPU8GqbqatUddGaSGXxScLWi/puUWYZ6L7ZdyZp+duvYHTrvFU/2JX4LrUlIQUnluEn8/LbZ7HBhq87ruyqeCJUF/5DIbUczeZlkYV+eDEKcKP+wmEbC/WobMueJMAH/m84Ymz9LTklyB4lUg4Tep0R39tdwYCiJ8aXvPEbXYifnEceuRD+WBeuvSRR4+tZVKHNZulngYjruhFbd/uPCTh/pz1Vx7X82O0Etlg/e1rWpWymY/fjL9ooQQTkTCRThEGxOs1Wht2B5QetztGbkwTnaBNfggiujsJ/p1OmHF83THj56wMyKYd8Fho+LJCyxcm9TIGJyLmGhT/LxG+jpaF7DrwkiMNGq/ScqlCZdlSiIifGUF75BTh53v/Hq/2qb7rW/qUms7eIEUnyyzk91LgLNwizBF/O5ys1YEWcsXR29FCGkUMw4KDxERKJGPnN7NPYA062JvDqi35K3VrEE/f5WufmdARCXSlG+R8BOkz9dps1v2IOxeHIjJpZ7RzLU2iLKZy8fjsXuL56fdtjUXiNO2aCC1Ywe8LKQlcva/hvGC4BV/Lc5tUqtdldzGakS9W9AWaZPrgVNjfl1OoPQYXn8oNcn5d6SNM8gdcoppvGpnw3oUyM4UF12eWlwSO26S+Xyiwy+kfBnCf61UJSuq6MPxQksahCGgdI7oV6RJh9snh9E/7Sd8Obc17gZkHQ6npO5D6WHrhEOEX/d3dzIP3m65HjwCirIxPWgrcK72MI8VeVO5zLcvrfb2Pj9ES+1WNZueXRuOCwwpWUSAEj5zIxBOeSx/5XK/jFsd689A5dAOWrBYHKUO7sglKBUohEfel4APyoApb2rUZ4ekKjkZdFPPPJzoAEFQx9hEeiJcuEPbJ2XJdlPqNBu2cwCUw7NuK9oUCEhGcIvz5LLu72eeCpmhg71i/pWWLYvoI9olyi/AnbufXaEW7Luqi4nw3rjcZGiVM4euj6dQ5XXDcIvw87PlchvXqBjoiRFFqAyZkw3P/gdQr6rDDpOJUcN7f8Fzjbq6O49DmMF6fFVsb4xfJqCUs5IcPzynC9Cv2fZsBEcaPX2kIkc//+UKKSSIU5zydhNukYjJuT/NvgMN0uxtWtPUgZbpDGltjGi0pK1OjuEE4GM+X4208/I2BXwcYYLCAJwDjuTJv6dESsYqdIjzFY/uwjNcaGF3NpdGy9SFLTMX0qNx9Pc8twkwFJXzAb96NbfMtx1vxAjk/cadJlmkvEjT2QnpOk/oJpLGzW3HTg42ywkKnq/mQTzIR+QoIYCWWQrpF+DWd1cD7jPgKn2Ub2m1+izdfLOGfQEmfPgUGUrpEmI91O9JCznE2xbcWFhJVTHNXz78ILBOdgAtqvY/ycokwM3m+LJu6obnr8oIftTCx5rYrYTKLzFfTiEcZO0EIc3lcAGL2ybgq6VamY2ql7TKOuPd6TEO6RRhO4mpYIgDArvQtSYGBRKcY7i4NF6HAWEQWwAKYUx/fzxHvZVTYx0KWDT835fbdI6GJwMTyYCKdJpW8P18X6x/HrCCSw5rfyfnNP5+Z+iwLEz/L2CVCCmBEDhGemN9bFnL6dLYp6CJo7Q3jlQJpGS+FlBMvkVOEiXLf767zGzfW+I7/OKYooMI2RhglGnYIrEj2onDq4/n9eF+P2Oa2xqLVrfqG46o0JFj7SZbGyQ8yiAHgEUK69fFl98kkxHXbVwga+tKYwEGqBM2KgKpE0q2PBHla/4ps2HTfhrLv66JBs9vFFS5TPJeabmr449bH8wNpXGxP9GcjV7CqOhJEDbT7FuJqfiYBszdgAnGfgPd/IujegBF0r6D/o6B7A3lzTvlgJt1C3XrvvpnV1HSq+/SpU6cf3SQb3r9u67DIYij1go7RR001SpLbixK35yKr2myPgwJYIYV0V5IC62eWuhorooAw49n1j/PFu+FXu7beoeiYNvkRhgso6AgTcQioMuEOt2/PgalTkl1LCTID1q+JkE7Q6CNjM9EgjcaE5Zy0rlGt3eGHjVZVCVPx9MEU8lAgpwQ6joqPdCgiWk+REPsNtfqaha+ds2KDefaR7iKVpDL6B7HRw5XlJmN/gkRuCmi2UYj/f3pKZDFWA+Frd7txHU6ausWEpkGrRSOvU5JkDBt3zJm8RYutIz3jhU7ej2ZXUbHlEMV3JSfpJLEWK+Edb3QQJoWEpWQALM2mAaw0y0IMS3BAO1sLZstsRHcXSP1EZ8ISh9bvGVf77Y8Mm9gD+WHDcI6VcHMFKkklcGFw1rINco/8BjCPmSkOZO4elNiE2MEo+ywg2qsgzKLwjj8PuxNcWqSQFZCee8sZ08zSRTInWxnJUnQQxlLeX3xqoJDZsuS9uKHwMYz5eETthpa7QFMKGB1U9Kub4wdJdsuKPEIabHcmEKMJCsm32Z7ERkf6HsO5Lx12U22zXKC+cEuf4qQkZh6gDcIvXSng9fvqjqjI080CibDIKzZbrsuWVt5kRNPoX99zpCbBWriDHTdRWyxhj1kVzJG5A/lJkoQ4I2TC4EXxyGgkld/r+Xg6XLiB1zLnOxfOaGrf3xWMx4GhUeJXSgHj5X0sUu5dS38XW9Nvs6CxbK3ZiLtYB2HZYLhP3JqQCFcI6rUOV1lkUKKyEOeE9i5dKZAm6E2S6hMJ6I/iSS5w13sqEYCe531kUREdH+UpzcFjK/zhzJ/715PuEjgLEPGIMMxfOj7iwN9PB98XBfCtcl5a2XoI8yl+giBB/zNiNxdo+Chd/LE7fGlMwVe2FGzZoXhByjWhTCT+G6slYVzP9y9qarEqcc+XvODdkoQRNEg+o5FlWBWEwe3e3FmeJ7ktSxwTP4vUZCbufWjcNjA6CEsb9Lgfz958eVPic61pendypNjEk/lsTOSKDNiwVfGRSd4kkEf3NMrcjA5urKUcimrogQJLhYiuFaOQVEYHBywMS8Neq8HXwh7Gyw1k8UZaWIsNjYicoj1r+MiV8DB6sYOjRFTIYl0NJ0EJB/LRPDDSoBCDdXx84+3c8+wf+ar+KXabmtQe1Os/TCFyJaFN+V7HcOIfqEkYvFDerceFwSMwOpPm1w2OyoU/ih4RqCD8oCRBu4eXhSYf+jnzsiiG4BWHFlw4tpS4A1RfB+HXq786U2wRB5t6xRE2Ks+C1ANxENvL4pxwJTjyxiggTAZ5A6l3J8zYwaumIAbXBTs6VxpGxSMR63UQFkbU38DuvGgAWTUUNb8icmctwllqkcVOgPYqCPc9JgJf9vAe5v0cKlHFo4Jma6g9pyZEx0iY5EpUfLxxkO0bcLbVcr8GBFfs4enodDSv6TRIWHL6+kygJSEZ9pCLUsF2x0EjFpI7fvSE2grHTGwaRcGxKhPu4Bw9env4p1q1S7o96tKZOaRcSJqCD8kFH8WjWAVhHhOMZQ8O4UbzsFoWNRqtNeHRu+MNgFFcZCLdaSD85B9fbH3VbruqUHoCF9LU/39hOl4koRgHBR6NCsLssJ/3+9A3+sPfJKec0VRDTh8Kdo2NEXkwmIhoGykgfLvhNdgbOYZ6165Zr6od2/g6Jx92rVfxaJpyIqArqZ94+9cv93CzykAhhT/iX9z3J3PLeTyKLsqHkqTvL3/Ozwfq7hR+n++EQpafS6scOJ8nMNPPAysMUgdhicOf9u4vpdzltXBhrKMs/r+35llqsgmhPjBCiHQQPkHw6o5nh9bjNslpJvKb0mSKczKhii4NikyYIwWE/zxPAMkvL5jLFT7UMuenGpruFjTAppNoiixkK0YFYQbVQc9fvV3vS55F+koc9yAveUtjqngkaCnRQLgDrlzczvQHHTb63hV9fa6rPkmQxcynZoLt9XlpqpPUt/Qnvm8FljuxqtEGi9o7EUUcxkuaSGfC/U1a7KPfau3rBi1KlXtvyhfTqQ3H5F2figRGxUc+Crqenf272oN41TvCSs1DP5g5JPRFiRsdh9HaWCep/YPvEFy3B2jEsmiW4MKfSWbpEHu+MgyYZsSwkZIEC+mPUCDdNxXNrqTJdiOT2XIwMcWcMQxZjgn7+OgXIHz587o8Tq5+07Tg2znECHqi6EsekPo0wVJwRAyBi5VXQFhGG72/uTihK7el2CBdPZWWdxBhagUf8TnSQPjxunbe12LxURQaYP/6b8rBfJkUMrETY0wU60qBxP1Pe3Ivxma7wuWbFyITrQf4lX42GR9i08+JOY2qFPRk9SfvL2Dgu7kVpEFQrty74ZkiCthm40xanaR+RNv7ebgQed7Elw5ELuJj7hqGxyiJCf46RmM1CT1Ld7+bw4RmvS143nNf94iTRGw+bOrAW1QQft2wlPcwBwXbggd9XYjPp8id3oE945xEQtzCGhNmnP5099YPGiSWlLilcXAiWVhjLNDLErsCDYS7x5/b4X45nIeTjXa9ajHFbCrhXA4TjlO28aJKBCREGkmVcVN/QOXd2GJWugQKQ73hqPF/98mUf8CKzrdzHy6sgvDzdX2d3VZru/1ZNpxi46f6MjhbwCRuLLPoSupfXLlzin0esC7OzaqMFzCH8S7jTiYxckSoiOVA8zdJDv3Z1573m+WOWmpVEOud02izMJ6IpUTqESkgjHhxwvwcogoWs9xx9Etazzd6zqFPwsiIpSQ2dD+rIHztXud75z9kLbC1GIXXw0+zOXiXEVT5HRNmnsvVFTq5jTfZtubmqnJXSyUbBghL8GPpIPw4wT7obi7M/NHFb2kncjIQ62n1sKSQSEGmqoAwA7Z6fyBPVl+TA5c1WJGzuRBRPKYxhk83dBBmy3jpfAIJbwFboL9EwqkK4BGShHwsK24MLUmPqezlcjy4o43Ves3BL7cXcmwyp49njwXpjoalSANhxht8xXESAbtYEwb60roovHsrAYWgxC1CpwLCvTyp6G5IMoxVjTMisxOoz04fnyALWISJx5zMWqORVKqpFHCOX/hKztdTVc6q5MXAk4wwCS8tCunRb0C4f3YyZfSsvD/FEp08dnHt2QcxOrNUOYFfRlcKPqX3N/Ae+0uMMVgHzuLgNc2Uq7EhEAUtCnHe6Ph46e6Xh0/qtxUIEfJsuI6icCblJjVWcGUU6ySV0fcoyeXs6YNNRQKZfxps1xdFsQvHxIAQ20jBR65Enusc/YE8muvPQ4Rs8E4aKabpeIGuAbAiFDXQ8VHeufgg3Gw5kcXvkmNTB4dlKA/JzpDYayDMBP37Bh7hDZh/ym0hZria92Lp1IQgb2mxlqpHGgjzxdn76CTZyus5+lYQxWBiihQShg+P2P/oICw7+Ir7xN9em7ZabtijuM6CaYI3GwlJquhqNtBJKoCrP5zOTpZmz61bE1bKwvHVizrI7pejco6ZjbEaPtLfBR3d212N/C07lazEYZDjabRIOT7BYnQ54qNwX2++s0BMimuqRDRXsywDtWCGvSUTOgh3KkkVHL707cudlaP0a8rbtNm6zRxjHocxkZ7szlglCb0xL0wE/O8FaQWsq6IpeXj/wlydjUAhOfcnu9NBWKT64+Pua9z87xO8MGp0m60pWP2MczMz+QyCIg2Eb9fj7ehB/a6lACnu1NxV7mjhHuEgkq2I0mkVEOat9eR7Cn8ly4zGZxo68yGXSEKo3OIo4a2ik1QGyn5GGvd9/Lbgx6JaUNauJ4pMIrYx95c+M2OcOgyYrw4hgjJcNHxnSF6PQdDwGQI7lODzgpmfSwdhvPsF2z55m2vXwjsGCulb1Ra8GxNDRkSsl9CRvjve6VUb9ie0LOFT8XXmMM2CU9nMGuLwxPAfuhzRPx6XDhXxvtdqk7PwOamqa4+JZ0HILWy5swI1SU/b3eU2nPrLOlZr6PRkqk7vm7D0FKJmjMj87nN1z+u3v+YODR0DV7CjpoYp0oQJeQTIXRToSXoYIR/vu5dm3+JC3KB7KDLCSu1oK+HYcsAsOzj4zTnp2h7IdfCv+SoHBqMuQ9F28VlLTHXFBsZwdqadePbYnXtlocNeNTk973AveEK6SIQx2B1bX2lMVRQmUT0cz2cP6htaiUiJXOZFOjyzsMcgC4qi9kCUiM6n4+Xgfi2QlWpdcT4nKYD3A0ZEPYUmbtTd+LT+Hy8JWNHxfnTYtuiD/FggLHVZDLE+ZZ5pKtO5L0f+X6XNKAH+idQTAAAAAElFTkSuQmCC);
      --color-bg-skeleton: rgba(var(--neutral-900), .5);
      --im-header-bg-start: #20202b;
      --im-header-bg-end: rgba(32, 32, 43, 0);
      --im-shareList-bg-start: #252632;
      --im-shareList-bg-end: rgba(37, 38, 50, 0);
      --im-swipper-mask-end: rgba(37, 38, 50, 0);
      --im-fill-hover: rgba(242, 242, 244, .08);
      --notice-header-bg-start: #20202b;
      --notice-header-bg-end: rgba(32, 32, 43, 0);
      --notice-fill-hover: rgba(242, 242, 244, .08);
      --color-line-l3: rgba(54, 55, 65, .4);
      --divider-background: linear-gradient(180deg, rgba(6, 7, 22, .6) 0%, rgba(6, 7, 22, 0) 100%);
      -webkit-tap-highlight-color: transparent;
      scrollbar-color: var(--color-secondary-default)transparent;
      scrollbar-width: thin;
      box-sizing: border-box;
      vertical-align: baseline;
      box-shadow: none;
      z-index: 100;
      height: 100%;
      caret-color: var(--color-primary);
      border: none;
      outline: none;
      flex-grow: 1;
      margin: 0;
      font-family: PingFang SC, DFPKingGothicGB-Regular, sans-serif;
      line-height: 22px;
      -webkit-app-region: no-drag !important;
      padding: 0 12px;
      border-top-left-radius: 12px !important;
      border-bottom-left-radius: 12px !important;
      width: 0;
      font-size: 16px;
      font-weight: 500;
      background: 0 0;
      color: rgba(255, 255, 255, .75);
      border: 1px solid grey;
    }
  </style>
  <link rel="stylesheet" href="https://lf-douyin-pc-web.douyinstatic.com/obj/douyin-pc-web/ies/douyin_web/client-entry~6.a07058c2.css">

</head>

<body>
  <div class="layui-layout layui-layout-admin">
    <div class="layui-header">
      <div class="layui-logo layui-hide-xs layui-bg-black">
        可类云
        <!-- ClayCMS -->
        <!-- <span class="layui-badge layui-bg-cyan">
          <i class="layui-icon layui-icon-home"></i>
          控制台
        </span> -->
      </div>




      <!-- 头部区域（可配合layui 已有的水平导航） -->
      <div class="layui-nav layui-layout-left" style="width:500px;height:100%;display:flex;padding:10px;margin-left:400px">


        <!-- <input class="layui-input search-input" placeholder="搜索歌谱、音乐和视频" style="border-radius: 2px 0 0 2px;">
        <button class="layui-btn layui-bg-blue" style="border-radius: 0 2px 2px 0;">

          <span style="font-size:20px">🔍️</span>
          搜索
        </button>
 -->

        <div class="QSoEc32i r93Su0FH">
          <div class="zJtEQV6E sCTX2ddh fiCBehRA MHsbLvCs">
            <div class="e87TTjIw">
              <div class="g7C3wQAd">
                <div class="QTeLs5S6 OXLFn8H3">小孩扶梯救奶奶反应</div>
              </div>
              <input class="st2xnJtZ YIde9aUh" data-e2e="searchbar-input" type="text" maxlength="100" placeholder="" value="">
            </div>
            <div class="WZCQdK95"></div><button class="JMEzcqbO Sg1meWK5" data-e2e="searchbar-button" type="button"><svg width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg" class="tO5FPupE">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M7.875 1.5a6.375 6.375 0 1 0 3.642 11.608l3.063 3.063a1.125 1.125 0 0 0 1.59-1.591l-3.062-3.063A6.375 6.375 0 0 0 7.875 1.5zM3.75 7.875a4.125 4.125 0 1 1 8.25 0 4.125 4.125 0 0 1-8.25 0z" fill="#4F5168"></path>
              </svg><span class="btn-title">搜索</span></button>
          </div>
        </div>


      </div>
      <ul class="layui-nav layui-layout-right">
        <li class="layui-nav-item layui-hide layui-show-sm-inline-block">
          <!-- <button class="layui-btn layui-btn-sm">上传文件</button> -->
          <button class="layui-btn layui-btn-sm">Upload File(s)</button>
        </li>
        <li class="layui-nav-item layui-hide layui-show-sm-inline-block">
          <a href="javascript:;">
            <img src="//unpkg.com/outeres@0.0.10/img/layui/icon-v2.png" class="layui-nav-img">
            Ricky C.
          </a>
          <dl class="layui-nav-child">
            <dd><a href="/profile" target="xxx">个人主页</a></dd>
            <dd><a href="javascript:;">退出</a></dd>
          </dl>
        </li>

      </ul>
    </div>
    <div class="layui-side layui-bg-black">
      <div class="layui-side-scroll">
        <!-- 左侧导航区域（可配合layui已有的垂直导航） -->
        <ul class="layui-nav layui-nav-tree layui-bg-black" lay-filter="test">
          <li class="layui-nav-item layui-this">
            <a href="/home" target="xxx">
              <span class="icon">🏠️</span>首页
            </a>
          </li>
          <li class="layui-nav-item">
            <a href="http://localhost:3000" target="xxx"><span class="icon">📽️</span>视频</a>
          </li>
          <li class="layui-nav-item">
            <a href="/nas" target="xxx"><span class="icon">💾</span>存储</a>
          </li>
          <li class="layui-nav-item">
            <a href="/wiki" target="xxx"><span class="icon">📖</span>知识库</a>
          </li>

          <li class="layui-nav-item">
            <a href="/users" target="xxx"><span class="icon">👥</span>用户</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">📒</span>笔记</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">🎼</span>音频</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">📄</span>文档</a>
          </li>
          <!-- <li class="layui-nav-item">
            <a href="/security" target="xxx">安全 Security</a>
          </li> -->
          <li class="layui-nav-item">
            <a href="/security" target="xxx"><span class="icon">🖼️</span>相册</a>
          </li>
          <li class="layui-nav-item">
            <a href="/security" target="xxx"><span class="icon">🖼️</span>NFT 市场</a>
          </li>
          <li class="layui-nav-item">
            <a href="/security" target="xxx"><span class="icon">🖼️</span>LaunchPad</a>
          </li>
          <li class="layui-nav-item">
            <a href="/security" target="xxx"><span class="icon">🖼️</span>投票插件</a>
          </li>
        </ul>



        <!-- <ul class="layui-nav layui-nav-tree" lay-filter="test">
          <li class="layui-nav-item layui-this">
            <a href="/home" target="xxx">
              <span class="icon">🏠️</span>首页
              <span class="title-2">Home</span></a>
          </li>
          <li class="layui-nav-item">
            <a href="http://localhost:3000" target="xxx"><span class="icon">📽️</span>视频 Videos</a>
          </li>
          <li class="layui-nav-item">
            <a href="/nas" target="xxx"><span class="icon">💾</span>存储 NAS</a>
          </li>
          <li class="layui-nav-item">
            <a href="/wiki" target="xxx"><span class="icon">📖</span>知识库 Wiki</a>
          </li>

          <li class="layui-nav-item">
            <a href="/users" target="xxx"><span class="icon">👥</span>用户 Users</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">📒</span>笔记 Note</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">🎼</span>音频 FM</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx"><span class="icon">📄</span>文档 Docs</a>
          </li>
      
          <li class="layui-nav-item">
            <a href="/security" target="xxx"><span class="icon">🖼️</span>相册 Photos</a>
          </li>
        </ul> -->


        <!-- <ul class="layui-nav layui-nav-tree" lay-filter="test">
          <li class="layui-nav-item layui-this">
            <a href="/home" target="xxx">首页</a>
          </li>
          <li class="layui-nav-item">
            <a href="http://localhost:3000" target="xxx">视频</a>
          </li>
          <li class="layui-nav-item">
            <a href="/nas" target="xxx">存储</a>
          </li>
          <li class="layui-nav-item">
            <a href="/wiki" target="xxx">维基</a>
          </li>

          <li class="layui-nav-item">
            <a href="/users" target="xxx">用户</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx">笔记</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx">音频</a>
          </li>
          <li class="layui-nav-item">
            <a href="/note" target="xxx">文档</a>
          </li>
        </ul> -->
      </div>
    </div>
    <div class="layui-body">
      <iframe src="/home" id="xxx" name="xxx"></iframe>
    </div>

  </div>

  <script src="//cdn.staticfile.net/layui/2.9.13/layui.js"></script>
  <script>
    //JS 
    layui.use(['element', 'layer', 'util'], function() {
      var element = layui.element;
      var layer = layui.layer;
      var util = layui.util;
      var $ = layui.$;

      //头部事件
      util.event('lay-header-event', {
        menuLeft: function(othis) { // 左侧菜单事件
          layer.msg('展开左侧菜单的操作', {
            icon: 0
          });
        },
        menuRight: function() { // 右侧菜单事件
          layer.open({
            type: 1,
            title: '更多',
            content: '<div style="padding: 15px;">处理右侧面板的操作</div>',
            area: ['260px', '100%'],
            offset: 'rt', // 右上角
            anim: 'slideLeft', // 从右侧抽屉滑出
            shadeClose: true,
            scrollbar: false
          });
        }
      });
    });
  </script>
</body>


</html>