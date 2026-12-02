import {prepareWithSegments,layout,layoutNextLineRange,materializeLineRange,clearCache} from '../vendor/pretext/layout.js';
import {createReportaje} from './reportaje-template.js';

for (const root of document.querySelectorAll('[data-composition]')) init(root);

async function init(root) {
    const editable=root.dataset.editable==='1',form=root.closest('form');
    const stage=root.querySelector('[data-composition-stage]'),lines=root.querySelector('[data-composition-lines]'),pictures=root.querySelector('[data-composition-images]');
    const field=root.querySelector('[data-layout-input]'),body=root.querySelector('[data-composition-body]');
    const status=root.querySelector('[data-composition-status]');
    const initialBody=root.dataset.bodyText||'';
    const headingDefaults={x:0,y:20,width:90,size:48,font:'Cormorant Garamond',align:'left',layer:'front',color:'wine',italicText:''};
    function normalize(value){
        const old=value.version!==2;
        return {...value,version:2,template:value.template||'free',report:{heroId:null,secondaryId:null,footerId:null,byline:'',sectionLabel:'Vida en comunidad',dropCap:true,...value.report},subtitle:value.subtitle||'',headerHeight:value.headerHeight||220,columns:value.columns||1,
            heading:{...headingDefaults,...value.heading},sections:(value.sections||[]).map(s=>({side:'left',...s})),
            images:(value.images||[]).map(image=>({crop:'none',focusX:50,focusY:50,caption:'',credit:'',...image,y:image.y+(old?220:0)}))};
    }
    let doc=normalize(JSON.parse(field?.value||root.dataset.document)),selected=doc.images[0]?.id,cache=new Map(),media=new Map();
    const headingBlock=root.querySelector('[data-heading-block]');
    let frame=0,ready=false,history=[],index=-1,context='',reservedHeight=0,mobile=false,drag=null,uploading=false,textTimer;
    const $=s=>root.querySelector(s), announce=text=>{if(status)status.textContent=text;};
    const sectionTemplate=root.nextElementSibling?.matches('template')?root.nextElementSibling:null;
    const reportaje=createReportaje(root,headingBlock,(x,y)=>{doc.heading.x=x;doc.heading.y=y;queue();},()=>{sync();notify();remember();});
    const sourceText=()=>body?body.value:initialBody;
    // Preserve paragraph boundaries in the server-rendered fallback.
    const paragraphs=()=>sourceText().split(/\n\s*\n|\n(?=## |>{1} )/).filter(p=>p.trim());
    function current(){return JSON.stringify({doc,body:body?.value,title:form?.elements.namedItem('title')?.value});}
    function notify(){
        if(!field)return;
        field.value=JSON.stringify(doc);
        field.dispatchEvent(new Event('input',{bubbles:true}));
    }
    function remember(){
        const value=current();if(history[index]!==value){history=history.slice(0,index+1);history.push(value);if(history.length>30)history.shift();index=history.length-1;}
        if(editable){$('[data-composition-undo]').disabled=index<=0;$('[data-composition-redo]').disabled=index>=history.length-1;}
    }
    function restore(offset){
        if(!history[index+offset])return;
        const saved=JSON.parse(history[index+=offset]);doc=normalize(saved.doc);body.value=saved.body;
        const title=form.elements.namedItem('title');if(title)title.value=saved.title;
        selected=doc.images[0]?.id;sync();syncSections();notify();remember();queue();
    }
    function sync(){
        if(!editable)return;
        $('[data-composition-font]').value=doc.font;$('[data-composition-size]').value=doc.size;
        $('[data-composition-template]').value=doc.template;
        $('[data-report-properties]').hidden=doc.template!=='reportaje-caith';
        for(const input of root.querySelectorAll('[data-report-field]'))input.value=doc.report[input.dataset.reportField]||'';
        $('[data-report-dropcap]').checked=doc.report.dropCap;
        for(const select of root.querySelectorAll('[data-report-role]')){
            select.replaceChildren(new Option('Imagen conceptual de la plantilla',''));
            doc.images.forEach(image=>select.add(new Option(image.alt,String(image.id))));select.value=doc.report[select.dataset.reportRole]||'';
        }
        $('[data-composition-subtitle]').value=doc.subtitle;
        $('[data-composition-header-height]').value=doc.headerHeight;
        $('[data-composition-columns]').value=doc.columns;
        for(const key of Object.keys(headingDefaults))$(`[data-heading-${key}]`).value=doc.heading[key];
        const select=$('[data-composition-selection]');select.replaceChildren();
        doc.images.forEach((image,i)=>{const option=document.createElement('option');option.value=image.id;option.textContent=`${i+1}. ${image.alt}`;select.append(option);});
        if(!doc.images.length){const option=document.createElement('option');option.textContent='Sin imágenes';option.value='';select.append(option);}
        select.value=selected||'';
        const image=doc.images.find(i=>i.id===selected);$('[data-image-properties]').hidden=!image;
        if(image)for(const key of ['wrap','width','padding','x','y','crop','focusX','focusY','caption','credit'])$(`[data-image-${key}]`).value=image[key];
        if(image)$('[data-image-description]').value=image.alt;
        $('[data-composition-upload]').disabled=uploading||doc.images.length>=5;
        $('[data-choose-composition-image]').disabled=uploading||doc.images.length>=5;
    }
    function syncSections(){
        if(!editable||!sectionTemplate)return;
        const list=$('[data-section-list]');list.replaceChildren();
        doc.sections.forEach((section,i)=>{
            const node=sectionTemplate.content.firstElementChild.cloneNode(true);node.dataset.sectionId=section.id;
            node.querySelector('[data-section-label]').textContent=`Sección ${i+1}`;
            node.querySelector('[data-section-up]').disabled=i===0;node.querySelector('[data-section-down]').disabled=i===doc.sections.length-1;
            for(const input of node.querySelectorAll('[data-section-field]'))input.value=section[input.dataset.sectionField]??'';
            list.append(node);
        });
        $('[data-section-add]').disabled=doc.sections.length>=10;
    }
    function queue(){if(!frame)frame=requestAnimationFrame(()=>{frame=0;render();});}
    function getImage(item){
        if(media.has(item.id))return media.get(item.id);
        const img=new Image(),caption=document.createElement('p'),data={img,caption,ratio:1,masks:new Map()};media.set(item.id,data);
        caption.className='composition-caption';caption.dataset.imageId=item.id;
        img.alt=item.alt;img.draggable=false;img.className='composition-image';img.dataset.imageId=item.id;
        img.addEventListener('load',()=>{
            data.ratio=img.naturalWidth/img.naturalHeight;
            data.masks.clear();
            queue();
        });
        img.addEventListener('error',()=>{img.hidden=true;announce('Una imagen no está disponible. Conservamos el texto y su posición guardada.');});
        if(editable){
            img.addEventListener('pointerdown',event=>{
                if(root.dataset.layoutMode==='stack'||root.classList.contains('composition-reading-mode')||event.button!==0)return;
                selected=item.id;sync();event.preventDefault();img.setPointerCapture(event.pointerId);
                const current=doc.images.find(i=>i.id===item.id);
                drag={id:item.id,x:event.clientX,y:event.clientY,left:parseFloat(img.style.left),top:current.y};queue();
            });
            img.addEventListener('pointermove',event=>{
                if(!drag||drag.id!==item.id)return;const current=doc.images.find(i=>i.id===item.id);
                current.x=Math.round(Math.max(0,Math.min(100,(drag.left+event.clientX-drag.x)/Math.max(1,stage.clientWidth-img.offsetWidth)*100)));
                current.y=Math.round(Math.max(0,Math.min(3000,drag.top+event.clientY-drag.y)));queue();
            });
            const finish=()=>{if(drag?.id===item.id){drag=null;sync();notify();remember();}};
            for(const name of ['pointerup','pointercancel','lostpointercapture'])img.addEventListener(name,finish);
        }
        img.src=root.dataset.assetTemplate.replace('987654321',String(item.id));return data;
    }
    const polygons={diagonal:[[0,0],[1,0],[1,.82],[.12,1],[0,.9]],torn:[[0,.03],[.14,.01],[.28,.04],[.43,0],[.61,.03],[.78,.01],[1,.04],[.98,.22],[1,.43],[.98,.64],[1,.85],[.97,.98],[.8,.95],[.63,1],[.47,.96],[.3,.99],[.16,.96],[0,1],[.02,.8],[0,.6],[.02,.4]]};
    function cropDefinition(item,data){
        const crop=item.crop||'none';
        const ratio=crop==='circle'?1:['oval','arch'].includes(crop)?0.8:['diagonal','torn'].includes(crop)?1.4:data.ratio;
        const clip=crop==='circle'||crop==='oval'?'ellipse(50% 50% at 50% 50%)':crop==='arch'?'inset(0 round 50% 50% 0 0 / 40% 40% 0 0)':polygons[crop]?`polygon(${polygons[crop].map(([x,y])=>`${x*100}% ${y*100}%`).join(',')})`:'none';
        return {crop,ratio,clip};
    }
    function maskFor(item,data){
        if(!data.img.naturalWidth)return null;
        const shape=cropDefinition(item,data),key=[shape.crop,item.focusX,item.focusY].join('|');
        if(data.masks.has(key))return data.masks.get(key);
        const c=document.createElement('canvas');c.width=Math.max(1,Math.round(320*Math.min(1,shape.ratio)));c.height=Math.max(1,Math.round(c.width/shape.ratio));
        try{
            const ctx=c.getContext('2d',{willReadFrequently:true});ctx.beginPath();
            if(['circle','oval'].includes(shape.crop))ctx.ellipse(c.width/2,c.height/2,c.width/2,c.height/2,0,0,Math.PI*2);
            else if(shape.crop==='arch'){
                ctx.moveTo(0,c.height);ctx.lineTo(0,c.height*.4);ctx.ellipse(c.width/2,c.height*.4,c.width/2,c.height*.4,0,Math.PI,Math.PI*2);ctx.lineTo(c.width,c.height);ctx.closePath();
            }else if(polygons[shape.crop]){polygons[shape.crop].forEach(([x,y],i)=>ctx[i?'lineTo':'moveTo'](x*c.width,y*c.height));ctx.closePath();}
            else ctx.rect(0,0,c.width,c.height);
            ctx.clip();const img=data.img;const scale=Math.max(c.width/img.naturalWidth,c.height/img.naturalHeight);
            const sw=c.width/scale,sh=c.height/scale;
            ctx.drawImage(img,(img.naturalWidth-sw)*item.focusX/100,(img.naturalHeight-sh)*item.focusY/100,sw,sh,0,0,c.width,c.height);
            const pixels=ctx.getImageData(0,0,c.width,c.height).data,rows=[];
            for(let y=0;y<c.height;y++){let left=c.width,right=-1;for(let x=0;x<c.width;x++)if(pixels[(y*c.width+x)*4+3]>35){left=Math.min(left,x);right=x;}rows.push(right<0?null:[left/c.width,(right+1)/c.width]);}
            if(data.masks.size>=12)data.masks.clear();data.masks.set(key,rows);return rows;
        }catch{announce('Se usa el ajuste rectangular porque no se pudo leer la silueta.');return null;}
    }
    function slots(y,height,width,boxes,minimum=Math.max(110,width*.26)){
        const intervals=[];
        for(const box of boxes){
            const pad=box.item.padding;if(y+height<=box.y-pad||y>=box.y+box.height+pad)continue;
            let left=box.x,right=left+box.width;const rows=box.rows;
            if(box.item.wrap==='alpha'&&rows&&y+height<box.y+box.photoHeight){
                const start=Math.max(0,Math.floor((y-pad-box.y)/box.photoHeight*rows.length)),end=Math.min(rows.length-1,Math.ceil((y+height+pad-box.y)/box.photoHeight*rows.length));let min=1,max=0;
                for(let i=start;i<=end;i++)if(rows[i]){min=Math.min(min,rows[i][0]);max=Math.max(max,rows[i][1]);}
                if(max<min)continue;left=box.x+min*box.width;right=box.x+max*box.width;
            }
            intervals.push([Math.max(0,left-pad),Math.min(width,right+pad)]);
        }
        intervals.sort((a,b)=>a[0]-b[0]);const merged=[];
        for(const interval of intervals){const last=merged.at(-1);if(last&&last[1]>=interval[0])last[1]=Math.max(last[1],interval[1]);else merged.push([...interval]);}
        let x=0;const available=[];for(const [left,right] of merged){if(left>x)available.push([x,left-x]);x=Math.max(x,right);}if(x<width)available.push([x,width-x]);
        return available.filter(([,w])=>w>=minimum);
    }
    function render(){
        if(!ready)return;
        const titleControl=form?.elements.namedItem('title');
        const actualTitle=titleControl?titleControl.value:$('[data-composition-title]').textContent;
        if(doc.template==='reportaje-caith'){
            const scroll={x:window.scrollX,y:window.scrollY};
            stage.hidden=true;reportaje.render(doc,actualTitle,sourceText(),mobile);
            if(window.scrollY!==scroll.y||window.scrollX!==scroll.x)window.scrollTo({left:scroll.x,top:scroll.y,behavior:'instant'});return;
        }
        reportaje.hide();stage.hidden=false;if(headingBlock.parentNode!==stage)stage.prepend(headingBlock);
        if(!stage.clientWidth)return;
        root.classList.add('composition-ready');
        const scroll={x:window.scrollX,y:window.scrollY},width=stage.clientWidth;
        const stacked=mobile||width<560;root.dataset.layoutMode=stacked?'stack':'flow';
        const font=`${doc.font==='Barlow'?400:500} ${doc.size}px "${doc.font}"`,lh=Math.round(doc.size*1.6);
        const titleNode=$('[data-composition-title]'),italic=doc.heading.italicText?.trim(),italicAt=italic?actualTitle.lastIndexOf(italic):-1;titleNode.replaceChildren();
        if(italicAt>=0){const em=document.createElement('em');em.textContent=italic;titleNode.append(actualTitle.slice(0,italicAt),em,actualTitle.slice(italicAt+italic.length));}else titleNode.textContent=actualTitle;
        const head=doc.heading,headWidth=stacked?width:width*head.width/100,headX=stacked?0:(width-headWidth)*head.x/100;
        Object.assign(headingBlock.style,{position:'absolute',left:headX+'px',top:(stacked?0:head.y)+'px',width:headWidth+'px',zIndex:!stacked&&head.layer==='back'?'0':'3',textAlign:head.align,color:!stacked&&head.color==='paper'?'#F5EFE6':'#5C162E'});
        Object.assign($('[data-composition-title]').style,{fontFamily:`"${head.font}"`,fontSize:(stacked?Math.min(40,head.size):head.size)+'px'});
        const openingBottom=(stacked?0:head.y)+headingBlock.offsetHeight+30;
        let bodyStart=stacked?openingBottom:Math.max(doc.headerHeight,openingBottom);
        const boxes=doc.images.map(item=>{
            const data=getImage(item),shape=cropDefinition(item,data),w=width*item.width/100,photoHeight=w/shape.ratio;
            const caption=[item.caption,item.credit].filter(Boolean).join(' · '),captionHeight=caption?layout(prepareWithSegments(caption,'400 14px "Barlow"'),w,20).height+8:0;
            return {item,data,shape,rows:maskFor(item,data),width:w,photoHeight,height:photoHeight+captionHeight,x:stacked||item.wrap==='block'?(width-w)/2:(width-w)*item.x/100,y:item.y};
        });
        const floating=boxes.filter(b=>!stacked&&b.item.wrap!=='block'),inline=boxes.filter(b=>stacked||b.item.wrap==='block');
        // The headline may overlap images; its subtitle remains in readable free space.
        const deck=$('[data-composition-deck]');deck.replaceChildren();
        Object.assign(deck.style,{position:'absolute',left:'0px',top:'0px',margin:'0',zIndex:'2',color:'#5C162E'});
        if(doc.subtitle){
            const deckFont='500 22px "Cormorant Garamond"',prepared=prepareWithSegments(doc.subtitle,deckFont);
            let cursor={segmentIndex:0,graphemeIndex:0},deckY=openingBottom-16,finished=false,guard=0;
            while(!finished&&guard++<1000){
                const available=slots(deckY,30,width,floating,140);if(!available.length){deckY+=30;continue;}
                let painted=false;
                for(const [x,w] of available){const range=layoutNextLineRange(prepared,Math.floor(w),cursor);if(!range){finished=true;break;}
                    const span=document.createElement('span');span.className='composition-line';span.textContent=materializeLineRange(prepared,range).text+' ';
                    Object.assign(span.style,{left:x+'px',top:deckY+'px',width:w+'px',font:deckFont,lineHeight:'30px'});deck.append(span);
                    if(range.end.segmentIndex===cursor.segmentIndex&&range.end.graphemeIndex===cursor.graphemeIndex){finished=true;break;}cursor=range.end;painted=true;
                }
                if(painted)deckY+=30;
            }
            bodyStart=Math.max(bodyStart,deckY+24);
        }
        const fragment=document.createDocumentFragment();let y=bodyStart,rowCount=0,inserted=0;
        const insert=box=>{box.y=y+box.item.padding;y=box.y+box.height+box.item.padding;inserted++;};
        const describe=(text,kind)=>{
            const heading=text.startsWith('## '),quote=kind==='quote'||text.startsWith('> '),clean=text.replace(/^(## |> )/,'').replace(/\*\*([^*]+)\*\*/g,'$1').replace(/\*([^*]+)\*/g,'$1');
            const paragraphFont=heading?`600 ${Math.round(doc.size*1.5)}px "Cormorant Garamond"`:quote?`italic 500 ${Math.round(doc.size*1.5)}px "Cormorant Garamond"`:font;
            const step=heading||quote?Math.round(lh*1.45):lh,key=paragraphFont+'|'+clean;
            if(!cache.has(key))cache.set(key,prepareWithSegments(clean,paragraphFont));return {handle:cache.get(key),heading,quote,paragraphFont,step};
        };
        const paint=(texts,columns=1,kind='text')=>{
            const count=!stacked&&width>=680?columns:1,gap=40,cw=(width-(count-1)*gap)/count,start=y;
            const target=count===2?texts.reduce((sum,text)=>{const d=describe(text,kind);return sum+layout(d.handle,cw,d.step).height+16;},0)/2:Infinity;
            let col=0,maxY=y,columnPainted=0;const section=document.createElement('section');section.dataset.sectionKind=kind;
            for(const text of texts){
                const d=describe(text,kind),p=document.createElement(d.heading?'h3':d.quote?'blockquote':'p');let cursor={segmentIndex:0,graphemeIndex:0},done=false;
                while(!done&&rowCount<35000){
                    if(col===0&&count===2&&columnPainted>=target&&(texts.length<2||(cursor.segmentIndex===0&&cursor.graphemeIndex===0))){maxY=Math.max(maxY,y);col=1;y=start;}
                    const columnX=col*(cw+gap);
                    const available=slots(y,d.step,width,floating,Math.max(85,cw*.26)).map(([x,w])=>[Math.max(x,columnX),Math.min(x+w,columnX+cw)-Math.max(x,columnX)]).filter(([,w])=>w>=Math.max(85,cw*.26));
                    if(!available.length){y+=d.step;rowCount++;continue;}
                    let painted=false;
                    for(const [x,w] of available){
                        const range=layoutNextLineRange(d.handle,Math.floor(w),cursor);if(!range){done=true;break;}
                        const line=materializeLineRange(d.handle,range),span=document.createElement('span');span.className='composition-line';span.textContent=line.text+' ';
                        Object.assign(span.style,{left:x+'px',top:y+'px',width:w+'px',font:d.paragraphFont,lineHeight:d.step+'px'});p.append(span);
                        if(range.end.segmentIndex===cursor.segmentIndex&&range.end.graphemeIndex===cursor.graphemeIndex){done=true;break;}
                        cursor=range.end;painted=true;
                    }
                    if(painted){y+=d.step;columnPainted+=d.step;rowCount++;}
                }
                y+=16;columnPainted+=16;maxY=Math.max(maxY,y);section.append(p);
            }
            y=maxY;fragment.append(section);
        };
        const main=paragraphs();
        if(stacked||doc.columns===1){for(const [i,text] of main.entries()){paint([text]);if(i===0&&inline[inserted])insert(inline[inserted]);}}
        else paint(main,doc.columns);
        for(const section of doc.sections){
            if(inline[inserted])insert(inline[inserted]);y+=20;
            if(!stacked&&section.columns===2){for(const box of floating)if(box.y<=y+lh*2&&box.y+box.height+box.item.padding>y)y=box.y+box.height+box.item.padding;}
            if(section.title)paint(['## '+section.title]);
            paint((section.body||'').split(/\n\s*\n/).filter(p=>p.trim()),section.columns,section.kind);
        }
        while(inline[inserted])insert(inline[inserted]);
        lines.replaceChildren(fragment);
        const ids=new Set(doc.images.map(i=>String(i.id)));for(const node of [...pictures.children])if(!ids.has(node.dataset.imageId))node.remove();
        for(const box of boxes){const img=box.data.img,caption=box.data.caption;img.alt=box.item.alt;img.dataset.selected=String(editable&&selected===box.item.id);if(!img.isConnected)pictures.append(img,caption);
            Object.assign(img.style,{left:box.x+'px',top:box.y+'px',width:box.width+'px',height:box.photoHeight+'px',clipPath:box.shape.clip,objectFit:'cover',objectPosition:`${box.item.focusX}% ${box.item.focusY}%`});
            caption.textContent=[box.item.caption,box.item.credit].filter(Boolean).join(' · ');caption.hidden=!caption.textContent;
            Object.assign(caption.style,{left:box.x+'px',top:(box.y+box.photoHeight+8)+'px',width:box.width+'px'});
        }
        const key=JSON.stringify([width,sourceText(),doc.sections,doc.font,doc.size,doc.images.map(i=>i.id),mobile]);
        const natural=Math.ceil(Math.max(y,...boxes.map(b=>b.y+b.height))+8);
        if(key!==context){context=key;reservedHeight=natural;}else reservedHeight=Math.max(reservedHeight,natural);
        stage.style.height=reservedHeight+'px';root.classList.add('composition-ready');root.dataset.ready='1';
        if(cache.size>150)cache=new Map([...cache].slice(-60));
        if(window.scrollY!==scroll.y||window.scrollX!==scroll.x)window.scrollTo({left:scroll.x,top:scroll.y,behavior:'instant'});
    }
    if(editable){
        sync();syncSections();remember();
        const applyReport=()=>{
            clearTimeout(textTimer);
            doc.template='reportaje-caith';doc.headerHeight=760;doc.font='Barlow';doc.size=17;doc.heading={...headingDefaults,y:340,width:62,size:96};
            const title=form.elements.namedItem('title');
            if(!title.value.trim()||title.value==='Borrador sin título')title.value='Aprender juntas.';
            doc.heading.italicText=title.value.trim().split(/\s+/).at(-1)||'';
            if(!doc.subtitle)doc.subtitle='La vida cotidiana también es un espacio para compartir saberes, escuchar y construir autonomía.';
            if(!body.value.trim())body.value='Este reportaje de ejemplo propone una forma de compartir aprendizajes y experiencias. Sustituye estos párrafos por tu propia historia antes de enviarla a revisión.\n\nLa conversación y el intercambio de ideas pueden abrir nuevas preguntas y posibilidades. Aquí puedes contar qué ocurrió, qué aprendiste y por qué quieres compartirlo.';
            if(!doc.sections.length)doc.sections=[
                {id:crypto.randomUUID(),title:'Los aprendizajes de cada día',body:'Este espacio continúa el relato de la columna izquierda. Puedes desarrollar una experiencia, explicar su contexto y compartir tus propias reflexiones.',kind:'text',columns:1,side:'left'},
                {id:crypto.randomUUID(),title:'',body:'La columna derecha acompaña la lectura con una imagen y otros momentos del relato. Sustituye este ejemplo por la continuación de tu artículo.',kind:'text',columns:1,side:'right'},
                {id:crypto.randomUUID(),title:'',body:'Compartir también es una forma de aprender.',kind:'quote',columns:1,side:'right'},
                {id:crypto.randomUUID(),title:'',body:'Cierra el artículo con aquello que te gustaría que la persona lectora recuerde. Revisa texto, imágenes y permisos antes de enviar tu publicación.',kind:'text',columns:1,side:'right'},
            ];
            sync();syncSections();notify();remember();queue();announce('Plantilla aplicada. Conservamos tus textos e imágenes; puedes cambiar los recursos de la portada, la columna derecha y el cierre.');
        };
        $('[data-apply-report]').addEventListener('click',applyReport);
        $('[data-composition-template]').addEventListener('change',event=>{if(event.target.value==='reportaje-caith'){applyReport();return;}doc.template='free';sync();notify();remember();queue();});
        root.querySelectorAll('[data-report-role]').forEach(input=>input.addEventListener('change',()=>{doc.report[input.dataset.reportRole]=input.value?Number(input.value):null;notify();remember();queue();}));
        root.querySelectorAll('[data-report-field]').forEach(input=>input.addEventListener('input',()=>{doc.report[input.dataset.reportField]=input.value;notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);}));
        $('[data-report-dropcap]').addEventListener('change',event=>{doc.report.dropCap=event.target.checked;notify();remember();queue();});
        $('[data-composition-reading]').addEventListener('click',event=>{
            const active=root.classList.toggle('composition-reading-mode');event.currentTarget.setAttribute('aria-pressed',String(active));event.currentTarget.textContent=active?'Mostrar edición':'Solo lectura';queue();
        });
        $('[data-composition-jump]').addEventListener('click',()=>root.querySelector('.composition-paper').scrollIntoView({block:'start',behavior:'instant'}));
        $('[data-composition-subtitle]').addEventListener('input',event=>{doc.subtitle=event.target.value;notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);});
        $('[data-composition-subtitle]').addEventListener('change',remember);
        for(const key of Object.keys(headingDefaults)){
            const input=$(`[data-heading-${key}]`);input.addEventListener('input',()=>{doc.heading[key]=['x','y','width','size'].includes(key)?Number(input.value):input.value;notify();queue();});input.addEventListener('change',remember);
        }
        for(const [selector,key] of [['header-height','headerHeight'],['columns','columns']]){
            const input=$(`[data-composition-${selector}]`);input.addEventListener('input',()=>{doc[key]=Number(input.value);notify();queue();});input.addEventListener('change',remember);
        }
        $('[data-heading-reset]').addEventListener('click',()=>{doc.heading={...headingDefaults};doc.headerHeight=220;sync();notify();remember();queue();});
        headingBlock.addEventListener('pointerdown',event=>{
            if(root.dataset.layoutMode==='stack'||root.classList.contains('composition-reading-mode')||event.button!==0)return;
            event.preventDefault();headingBlock.setPointerCapture(event.pointerId);
            drag={id:'heading',x:event.clientX,y:event.clientY,left:parseFloat(headingBlock.style.left),top:doc.heading.y};
        });
        headingBlock.addEventListener('pointermove',event=>{
            if(drag?.id!=='heading')return;
            doc.heading.x=Math.round(Math.max(0,Math.min(100,(drag.left+event.clientX-drag.x)/Math.max(1,stage.clientWidth-headingBlock.offsetWidth)*100)));
            doc.heading.y=Math.round(Math.max(0,Math.min(900,drag.top+event.clientY-drag.y)));queue();
        });
        const finishHeading=()=>{if(drag?.id==='heading'){drag=null;sync();notify();remember();}};
        for(const name of ['pointerup','pointercancel','lostpointercapture'])headingBlock.addEventListener(name,finishHeading);
        $('[data-section-add]').addEventListener('click',()=>{
            if(doc.sections.length>=10)return;
            doc.sections.push({id:crypto.randomUUID(),title:'',body:'',kind:'text',columns:1,side:'left'});syncSections();notify();remember();queue();
        });
        $('[data-section-list]').addEventListener('input',event=>{
            const input=event.target.closest('[data-section-field]');if(!input)return;
            const section=doc.sections.find(s=>s.id===input.closest('[data-section-id]').dataset.sectionId);if(!section)return;
            section[input.dataset.sectionField]=input.dataset.sectionField==='columns'?Number(input.value):input.value;notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);
        });
        $('[data-section-list]').addEventListener('change',remember);
        $('[data-section-list]').addEventListener('click',event=>{
            const button=event.target.closest('button');if(!button)return;const container=button.closest('[data-section-id]');if(!container)return;
            const i=doc.sections.findIndex(s=>s.id===container.dataset.sectionId);if(i<0)return;
            if(button.hasAttribute('data-section-remove'))doc.sections.splice(i,1);
            else{const next=i+(button.hasAttribute('data-section-up')?-1:1);if(next<0||next>=doc.sections.length)return;[doc.sections[i],doc.sections[next]]=[doc.sections[next],doc.sections[i]];}
            syncSections();notify();remember();queue();
        });
        $('[data-choose-composition-image]').addEventListener('click',()=>$('[data-composition-upload]').click());
        $('[data-image-description]').addEventListener('input',event=>{
            const image=doc.images.find(i=>i.id===selected);if(!image)return;
            image.alt=event.target.value.slice(0,250);
            const option=$('[data-composition-selection]').selectedOptions[0];if(option)option.textContent=`${doc.images.indexOf(image)+1}. ${image.alt||'Sin descripción'}`;
            notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);
        });
        $('[data-image-description]').addEventListener('change',remember);
        $('[data-composition-undo]').addEventListener('click',()=>restore(-1));$('[data-composition-redo]').addEventListener('click',()=>restore(1));
        $('[data-composition-mobile]').addEventListener('click',event=>{mobile=!mobile;root.classList.toggle('composition-mobile',mobile);event.currentTarget.setAttribute('aria-pressed',String(mobile));queue();});
        $('[data-composition-selection]').addEventListener('change',event=>{selected=Number(event.target.value);sync();queue();});
        for(const key of ['wrap','width','padding','x','y','crop','focusX','focusY','caption','credit']){
            const input=$(`[data-image-${key}]`);
            input.addEventListener('input',()=>{const image=doc.images.find(i=>i.id===selected);if(image){image[key]=['wrap','crop','caption','credit'].includes(key)?input.value:Number(input.value);notify();queue();}});
            input.addEventListener('change',remember);
        }
        for(const key of ['font','size']){const input=$(`[data-composition-${key}]`);input.addEventListener('input',()=>{doc[key]=key==='size'?Number(input.value):input.value;notify();queue();});input.addEventListener('change',remember);}
        $('[data-image-remove]').addEventListener('click',()=>{doc.images=doc.images.filter(i=>i.id!==selected);for(const key of ['heroId','secondaryId','footerId'])if(doc.report[key]===selected)doc.report[key]=null;selected=doc.images[0]?.id;sync();notify();remember();queue();});
        $('[data-image-reset]').addEventListener('click',()=>{const image=doc.images.find(i=>i.id===selected);if(image)Object.assign(image,{x:0,y:0,width:42,padding:14});sync();notify();remember();queue();});
        body.addEventListener('input',()=>{notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);});
        body.addEventListener('change',remember);form.elements.namedItem('title')?.addEventListener('input',()=>{notify();queue();clearTimeout(textTimer);textTimer=setTimeout(remember,600);});
        field.addEventListener('change',()=>{try{doc=normalize(JSON.parse(field.value));sync();syncSections();queue();}catch{announce('No se pudo recuperar la composición local. Vuelve a abrir el borrador.');}});
        form.addEventListener('submit',event=>{if(uploading){event.preventDefault();announce('Espera a que termine de guardarse la imagen antes de enviar.');}},true);
        $('[data-composition-upload]').addEventListener('change',async event=>{
            const file=event.target.files[0];event.target.value='';
            if(!file)return;
            const suppliedAlt=$('[data-image-alt]').value.trim();
            const alt=suppliedAlt||file.name.replace(/\.[^.]+$/,'').replace(/[_-]+/g,' ').slice(0,250)||'Imagen de la publicación';
            if(doc.images.length>=5||file.size>3*1024*1024||!['image/png','image/jpeg','image/webp'].includes(file.type)){announce('Puedes añadir hasta 5 imágenes PNG, JPG o WebP de hasta 3 MB cada una.');return;}
            uploading=true;sync();announce('Guardando imagen privada…');const data=new FormData();data.set('image',file);data.set('alt',alt);
            try{
                const response=await fetch(root.dataset.uploadUrl,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:data});
                const result=await response.json();if(!response.ok)throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo guardar la imagen.');
                doc.images.push({id:result.id,alt:result.alt,x:doc.images.length%2?100:0,y:doc.headerHeight+doc.images.length*220,width:42,padding:14,wrap:'alpha',crop:'none',focusX:50,focusY:50,caption:'',credit:''});selected=result.id;
                $('[data-image-alt]').value='';
                notify();remember();queue();announce(suppliedAlt?'Imagen guardada. Puedes moverla sobre el texto.':'Imagen añadida. Revisa su descripción en «Descripción de la imagen seleccionada».');
            }catch(error){announce(error.message);}finally{uploading=false;sync();}
        });
    }
    let oldWidth=0;new ResizeObserver(entries=>{const width=entries[0].contentRect.width;if(Math.abs(width-oldWidth)>.5){oldWidth=width;queue();}}).observe(stage);
    let reportWidth=0;new ResizeObserver(entries=>{const width=entries[0].contentRect.width;if(Math.abs(width-reportWidth)>.5){reportWidth=width;if(doc.template==='reportaje-caith')queue();}}).observe(root.querySelector('.composition-paper'));
    await document.fonts.ready;clearCache();ready=true;render();announce('Composición lista. Arrastra una imagen o usa sus controles.');
    document.fonts.addEventListener('loadingdone',()=>{clearCache();cache.clear();queue();});
}
