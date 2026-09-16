<!DOCTYPE html>
<html lang="zh">
<head>
<meta charset="UTF-8">
<meta name="color-scheme" content="light">
<title>矩形绘制工具</title>

<style>
html{color-scheme:light}
body{margin:0;font-family:Arial;background:#fff;color:#000}
.container{display:flex;height:100vh}
.left{width:260px;padding:20px;border-right:1px solid #ccc;background:#fff}
.right{flex:1;padding:20px;background:#fff}
canvas{border:1px solid #888;background:#fff}
input{width:100%;margin-bottom:10px;padding:6px;background:#fff;color:#000;border:1px solid #ccc}
button{width:100%;padding:8px;background:#fff;color:#000;border:1px solid #ccc}
</style>
</head>

<body>

<div class="container">

<div class="left">

名字
<input id="nameInput" type="text">

长度
<input id="lengthInput" type="number">

宽度
<input id="widthInput" type="number">

<button onclick="addRect()">添加</button>

</div>

<div class="right">
<canvas id="canvas" width="900" height="600"></canvas>
</div>

</div>

<script>

const canvas=document.getElementById("canvas");
const ctx=canvas.getContext("2d");

let rects=[];

let dragging=false;
let dragIndex=-1;
let offsetX=0;
let offsetY=0;

const deleteSize=14;

function randomDarkColor(){
    const r=Math.floor(Math.random()*120);
    const g=Math.floor(Math.random()*120);
    const b=Math.floor(Math.random()*120);
    return `rgb(${r},${g},${b})`;
}

function addRect(){

    const name=document.getElementById("nameInput").value;
    const w=parseFloat(document.getElementById("lengthInput").value);
    const h=parseFloat(document.getElementById("widthInput").value);

    if(!w || !h){
        alert("请输入长度和宽度");
        return;
    }

    rects.push({
        x:50,
        y:50,
        w:w,
        h:h,
        name:name,
        color:randomDarkColor()
    });

    draw();
}

function draw(){

    ctx.clearRect(0,0,canvas.width,canvas.height);

    ctx.font="14px Arial";

    rects.forEach(r=>{

        ctx.strokeStyle=r.color;
        ctx.fillStyle=r.color;

        ctx.strokeRect(r.x,r.y,r.w,r.h);

        drawDimension(r);
        drawName(r);
        drawDelete(r);

    });

}

function drawDimension(r){

    const offset=15;

    ctx.fillText(r.w, r.x+r.w/2-10, r.y-offset);
    ctx.fillText(r.h, r.x+r.w+offset, r.y+r.h/2);

}

function drawName(r){

    ctx.fillText(
        r.name || "",
        r.x + r.w/2 - 10,
        r.y + r.h + 18
    );

}

function drawDelete(r){

    ctx.fillText(
        "X",
        r.x+r.w-deleteSize,
        r.y+deleteSize
    );

}

canvas.addEventListener("mousedown",e=>{

    const rect=canvas.getBoundingClientRect();
    const mx=e.clientX-rect.left;
    const my=e.clientY-rect.top;

    for(let i=rects.length-1;i>=0;i--){

        const r=rects[i];

        if(
            mx>=r.x+r.w-deleteSize &&
            mx<=r.x+r.w &&
            my>=r.y &&
            my<=r.y+deleteSize
        ){
            rects.splice(i,1);
            draw();
            return;
        }

        if(mx>=r.x && mx<=r.x+r.w && my>=r.y && my<=r.y+r.h){

            dragging=true;
            dragIndex=i;

            offsetX=mx-r.x;
            offsetY=my-r.y;

            return;
        }
    }

});

canvas.addEventListener("mousemove",e=>{

    if(!dragging) return;

    const rect=canvas.getBoundingClientRect();
    const mx=e.clientX-rect.left;
    const my=e.clientY-rect.top;

    const r=rects[dragIndex];

    r.x=mx-offsetX;
    r.y=my-offsetY;

    draw();

});

canvas.addEventListener("mouseup",()=>dragging=false);
canvas.addEventListener("mouseleave",()=>dragging=false);

draw();

</script>

</body>
</html>