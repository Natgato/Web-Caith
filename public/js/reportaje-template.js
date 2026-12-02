const make=(tag,className,text)=>{const node=document.createElement(tag);if(className)node.className=className;if(text!==undefined)node.textContent=text;return node;};

export function createReportaje(root,headingBlock,onMove,onFinish){
    const paper=root.querySelector('.composition-paper');
    const article=make('div','reportaje-caith');article.hidden=true;paper.append(article);
    const meta=make('div','reportaje-meta'),category=make('span'),date=make('span');meta.append(category,date);
    const opening=make('div','reportaje-opening');opening.dataset.titleArea='';
    const hero=make('img','reportaje-hero'),intro=make('p','reportaje-intro'),byline=make('p','reportaje-byline');
    const columns=make('div','reportaje-columns'),left=make('div','reportaje-left'),right=make('div','reportaje-right'),full=make('div','reportaje-full');
    const notice=make('p','reportaje-notice');
    const end=make('div','reportaje-end'),explore=make('a','','Seguir explorando ↗');explore.href=root.dataset.reportExplore;
    end.append(notice,explore);columns.append(left,right);article.append(meta,opening,columns,full,end);
    opening.append(hero,intro,byline);
    let signature='',lastDoc=null,openingKey='',openingFloor=0;
    const text=(parent,source,drop=false)=>{
        const container=make('div',drop?'reportaje-initial':'reportaje-text');
        for(const line of (source||'').split(/\n\s*\n/).filter(p=>p.trim())){
            const heading=line.startsWith('## '),quote=line.startsWith('> '),node=make(heading?'h3':quote?'blockquote':'p');
            const clean=line.replace(/^(## |> )/,'');
            for(const part of clean.split(/(\*\*[^*]+\*\*|\*[^*]+\*)/)){
                if(part.startsWith('**')&&part.endsWith('**'))node.append(make('strong','',part.slice(2,-2)));
                else if(part.startsWith('*')&&part.endsWith('*'))node.append(make('em','',part.slice(1,-1)));
                else node.append(part);
            }
            container.append(node);
        }
        parent.append(container);
    };
    const assetUrl=id=>root.dataset.assetTemplate.replace('987654321',String(id));
    function role(doc,name,fallback){const item=doc.images.find(i=>i.id===doc.report[name]);return {item,url:item?assetUrl(item.id):fallback};}
    function picture(doc,name,fallback,alt){
        const resource=role(doc,name,fallback),figure=make('figure','reportaje-figure'),img=make('img');
        img.src=resource.url;img.alt=resource.item?.alt||alt;img.loading='lazy';
        if(resource.item)img.style.objectPosition=`${resource.item.focusX}% ${resource.item.focusY}%`;
        const caption=resource.item?[resource.item.caption,resource.item.credit].filter(Boolean).join(' · '):'Imagen conceptual · propuesta visual';
        figure.append(img);if(caption)figure.append(make('figcaption','',caption));return figure;
    }
    let moving=null;
    headingBlock.addEventListener('pointerdown',event=>{
        if(root.dataset.activeTemplate!=='reportaje-caith'||root.dataset.editable!=='1'||root.classList.contains('composition-reading-mode')||root.dataset.layoutMode==='stack'||event.button!==0)return;
        event.preventDefault();event.stopImmediatePropagation();headingBlock.setPointerCapture(event.pointerId);
        moving={x:event.clientX,y:event.clientY,startX:lastDoc.heading.x,startY:lastDoc.heading.y,width:opening.clientWidth};
    },true);
    headingBlock.addEventListener('pointermove',event=>{
        if(!moving)return;event.stopImmediatePropagation();
        onMove(Math.round(Math.max(0,Math.min(100,moving.startX+(event.clientX-moving.x)/Math.max(1,opening.clientWidth*.93-headingBlock.offsetWidth)*100))),Math.round(Math.max(0,Math.min(900,moving.startY+(event.clientY-moving.y)*1000/moving.width))));
    },true);
    const finish=event=>{if(moving){event.stopImmediatePropagation();moving=null;onFinish();}};
    for(const event of ['pointerup','pointercancel','lostpointercapture'])headingBlock.addEventListener(event,finish,true);
    return {
        hide(){article.hidden=true;root.dataset.activeTemplate='free';},
        render(doc,title,body,mobile){
            article.hidden=false;root.dataset.activeTemplate='reportaje-caith';lastDoc=doc;
            root.classList.add('composition-ready');
            const width=paper.clientWidth,stacked=mobile||width<600;root.dataset.layoutMode=stacked?'stack':'flow';
            article.classList.toggle('reportaje-mobile',stacked);
            if(headingBlock.parentNode!==opening)opening.append(headingBlock);
            const h2=headingBlock.querySelector('[data-composition-title]');h2.replaceChildren();
            const italic=doc.heading.italicText?.trim(),at=italic?title.lastIndexOf(italic):-1;
            if(at>=0){h2.append(title.slice(0,at).trimEnd(),' ',document.createElement('br'),make('em','',italic),title.slice(at+italic.length));}else h2.textContent=title;
            const scale=opening.clientWidth/1000,size=stacked?Math.min(44,doc.heading.size):doc.heading.size*scale;
            const titleWidth=Math.min(93,doc.heading.width);
            Object.assign(headingBlock.style,{position:stacked?'relative':'absolute',left:stacked?'0px':(3.5+(93-titleWidth)*doc.heading.x/100)+'%',top:stacked?'0px':(doc.heading.y*scale)+'px',width:stacked?'100%':titleWidth+'%',zIndex:doc.heading.layer==='back'?'0':'3',color:stacked||doc.heading.color!=='paper'?'#5C162E':'#F5EFE6',textAlign:doc.heading.align});
            Object.assign(h2.style,{fontFamily:`"${doc.heading.font}"`,fontSize:size+'px'});
            const titleBottom=stacked?0:doc.heading.y*scale+headingBlock.offsetHeight;
            intro.textContent=doc.subtitle;intro.hidden=!doc.subtitle;
            const leadTop=Math.max(550*scale,titleBottom+25*scale);
            Object.assign(intro.style,{top:stacked?'auto':leadTop+'px'});
            byline.replaceChildren(make('span','',doc.report.byline||root.closest('form')?.elements.namedItem('public_name')?.value||root.dataset.reportByline),make('em','',`${Math.max(1,Math.ceil((body+' '+doc.sections.map(s=>s.body).join(' ')).split(/\s+/).length/200))} min de lectura`));
            Object.assign(byline.style,{top:stacked?'auto':(leadTop+intro.offsetHeight+20*scale)+'px'});
            const nextOpeningKey=JSON.stringify([width,title,doc.subtitle,stacked]);
            const naturalOpening=Math.ceil(Math.max(735*scale,leadTop+intro.offsetHeight+byline.offsetHeight+55*scale));
            if(nextOpeningKey!==openingKey){openingKey=nextOpeningKey;openingFloor=naturalOpening;}else openingFloor=Math.max(openingFloor,naturalOpening);
            opening.style.minHeight=stacked?'0px':openingFloor+'px';
            article.style.setProperty('--report-body-size',doc.size+'px');article.style.setProperty('--report-body-font',`"${doc.font}"`);
            category.textContent=(doc.report.sectionLabel||'Vida en comunidad').toLocaleUpperCase('es');date.textContent=root.dataset.reportDate;
            const cover=role(doc,'heroId',root.dataset.reportHero);if(hero.getAttribute('src')!==cover.url)hero.src=cover.url;
            hero.alt=cover.item?.alt||'Escena conceptual de un patio cusqueño con libros y cantuta';
            hero.style.maskImage=`url("${root.dataset.reportHero}")`;hero.style.maskSize='100% 100%';
            hero.style.objectPosition=cover.item?`${cover.item.focusX}% ${cover.item.focusY}%`:'50% 50%';
            const next=JSON.stringify([body,doc.sections,doc.images,doc.report]);
            if(next!==signature){
                signature=next;left.replaceChildren();right.replaceChildren();full.replaceChildren();
                const leftSections=doc.sections.filter(s=>s.side!=='right'&&s.side!=='full');
                if(leftSections[0]?.title)left.append(make('h3','',leftSections[0].title));
                text(left,body,doc.report.dropCap);
                for(const [i,section] of leftSections.entries()){
                    if(i>0&&section.title)left.append(make('h3','',section.title));
                    const block=make(section.kind==='quote'?'blockquote':'section',section.kind==='quote'?'reportaje-quote':'');text(block,section.body);left.append(block);
                }
                right.append(picture(doc,'secondaryId',root.dataset.reportSecondary,'Imagen conceptual de unas manos escribiendo en un cuaderno'));
                for(const section of doc.sections.filter(s=>s.side==='right')){
                    if(section.title)right.append(make('h3','',section.title));const block=make(section.kind==='quote'?'blockquote':'section',section.kind==='quote'?'reportaje-quote':'');text(block,section.body);right.append(block);
                }
                for(const section of doc.sections.filter(s=>s.side==='full')){const block=make('section');if(section.title)block.append(make('h3','',section.title));text(block,section.body);full.append(block);}
                const footer=role(doc,'footerId',root.dataset.reportFooter),books=make('img','reportaje-books');books.src=footer.url;books.alt=footer.item?.alt||'Recorte conceptual de libros abiertos con flores de cantuta';books.loading='lazy';left.append(books);
                const conceptual=['heroId','secondaryId','footerId'].some(key=>!doc.report[key]);notice.textContent=conceptual?'Propuesta visual con imágenes conceptuales; no documenta actividades reales.':'';
            }
            root.dataset.ready='1';root.classList.add('composition-ready');
        },
    };
}
