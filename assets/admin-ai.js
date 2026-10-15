/**
 * WWB SEO Master
 *
 * Copyright (c) 2026 Wild Web Builder
 * https://wildwebbuilder.com
 *
 * Licensed under the GNU General Public License v2.0 or later.
 * You may redistribute and modify this software under the GPL.
 *
 * @package WWB_SEO_Master
 * @copyright 2026 Wild Web Builder
 * @license GPL-2.0-or-later
 */

(function(){
    'use strict';
    const panel=document.querySelector('.wwb-ai-assistant');
    if(!panel||!window.wwbSeoLive){return;}
    const analyze=panel.querySelector('.wwb-ai-analyze');
    if(!analyze){return;}
    const status=panel.querySelector('.wwb-ai-status');
    const spinner=panel.querySelector('.spinner');
    const results=panel.querySelector('.wwb-ai-results');
    const suggestions=panel.querySelector('.wwb-ai-suggestions');
    const scoreComparison=panel.querySelector('.wwb-ai-score-comparison');
    const insights=panel.querySelector('.wwb-ai-insights');
    const applyButton=panel.querySelector('.wwb-ai-apply');
    const applySaveButton=panel.querySelector('.wwb-ai-apply-save');
    const undoButton=panel.querySelector('.wwb-ai-undo');
	const selectAll=panel.querySelector('.wwb-ai-select-all');
	const selectedCount=panel.querySelector('.wwb-ai-selected-count');
	const reanalyze=panel.querySelector('.wwb-ai-reanalyze');
	const competitorResearch=panel.querySelector('.wwb-ai-competitor-research');
	const originalApplyLabel=applyButton.textContent;
	let latest=null;
	let snapshot=null;
	let pendingSave=false;

	function hasAnswerBlock(content){
		return /\[wwbseo_answer(?:\s|\])/i.test(String(content||''));
	}

	function hasFaqQuestion(content,question){
		const wanted=String(question||'').replace(/\s+/g,' ').trim().toLocaleLowerCase();
		if(!wanted){return false;}
		const expression=/\[wwbseo_faq\s+[^\]]*question=(?:"([^"]*)"|'([^']*)')[^\]]*\]/gi;
		let match;
		while((match=expression.exec(String(content||'')))!==null){
			const existing=String(match[1]||match[2]||'').replace(/\s+/g,' ').trim().toLocaleLowerCase();
			if(existing===wanted){return true;}
		}
		return false;
	}

    const fieldMap={
        seo_title:{label:'SEO title',selector:'[name="wwb_seo[title]"]',impact:'SEO',max:90},
        meta_description:{label:'Meta description',selector:'[name="wwb_seo[description]"]',impact:'SEO',max:160},
        focus_phrase:{label:'Focus phrase',selector:'[name="wwb_seo[focus_keyword]"]',impact:'SEO'},
        social_title:{label:'Social title',selector:'[name="wwb_seo[og_title]"]',impact:'Social',max:90},
        social_description:{label:'Social description',selector:'[name="wwb_seo[og_description]"]',impact:'Social',max:160},
        primary_topic:{label:'Primary topic',selector:'[name="wwb_seo[primary_topic]"]',impact:'Content / AIO'},
        search_intent:{label:'Search intent',selector:'[name="wwb_seo[search_intent]"]',impact:'Strategy'},
        schema_type:{label:'Schema type',selector:'[name="wwb_seo[schema_type]"]',impact:'AIO / GEO'}
    };

    function esc(value){
        const node=document.createElement('div');
        node.textContent=String(value??'');
        return node.innerHTML;
    }

    function fieldValue(selector){
        return document.querySelector(selector)?.value||'Not set';
    }

    function rawFieldValue(selector){
        return document.querySelector(selector)?.value||'';
    }

    function metadataMatchesSavedAnalysis(data){
        if(!data?.analyzed_meta){return false;}
        return Object.keys(fieldMap).every(function(key){
            return rawFieldValue(fieldMap[key].selector).trim()===String(data.analyzed_meta[key]??'').trim();
        });
    }

    function recommendationIsSafe(key,value){
        const config=fieldMap[key];
        if(!config){return true;}
        const text=String(value??'').trim();
        return text!==''&&(!config.max||Array.from(text).length<=config.max);
    }

    function postContent(){
        let content=document.querySelector('#content')?.value||'';
        if(window.wp?.data?.select){try{content=wp.data.select('core/editor').getEditedPostContent()||content;}catch(error){}}
        if(window.tinymce?.get('content')){content=window.tinymce.get('content').getContent()||content;}
        return content;
    }

	function setContent(content){
		if(window.wp?.data?.dispatch){try{wp.data.dispatch('core/editor').editPost({content:content});}catch(error){}}
		const textarea=document.querySelector('#content');
		if(textarea){textarea.value=content;textarea.dispatchEvent(new Event('input',{bubbles:true}));}
		if(window.tinymce?.get('content')){window.tinymce.get('content').setContent(content);}
		if(window.wwbSeoSaveState){window.wwbSeoSaveState.refresh();}
    }

    function setField(selector,value){
        const field=document.querySelector(selector);
        if(!field){return;}
        field.value=value;
        field.dispatchEvent(new Event('input',{bubbles:true}));
        field.dispatchEvent(new Event('change',{bubbles:true}));
    }

    function shortcodeText(value){
        return String(value||'').replace(/\[/g,'&#91;').replace(/\]/g,'&#93;');
    }

    function scoreCard(key,current,potential){
        const delta=Math.max(0,potential-current);
        return '<div class="wwb-ai-score-card"><span>'+esc(key.toUpperCase())+'</span><div><strong>'+esc(current)+'</strong><i aria-hidden="true">→</i><strong>'+esc(potential)+'</strong></div><small>'+(delta?('+'+esc(delta)+' potential'):'Already strong')+'</small></div>';
    }

    function proposedControl(key,proposed){
        if(key==='search_intent'){
            const options=['informational','commercial','transactional','navigational','local'];
            return '<select class="wwb-ai-proposed" aria-label="Proposed search intent">'+options.map(function(option){return '<option value="'+esc(option)+'" '+(option===proposed?'selected':'')+'>'+esc(option.charAt(0).toUpperCase()+option.slice(1))+'</option>';}).join('')+'</select>';
        }
        if(key==='schema_type'){
            const source=document.querySelector(fieldMap.schema_type.selector);
            if(source){return '<select class="wwb-ai-proposed" aria-label="Proposed schema type">'+Array.from(source.options).map(function(option){return '<option value="'+esc(option.value)+'" '+(option.value===proposed?'selected':'')+'>'+esc(option.textContent)+'</option>';}).join('')+'</select>';}
        }
        const max=fieldMap[key]?.max||(fieldMap[key]?.selector.includes('primary_topic')?120:0);
        return '<textarea class="wwb-ai-proposed" rows="2" '+(max?'maxlength="'+max+'"':'')+' aria-label="Proposed '+esc(labelFor(key))+'">'+esc(proposed)+'</textarea>';
    }

    function labelFor(key){return fieldMap[key]?.label||key;}

    function improvementCard(key,label,current,proposed,impact,checked){
        if(!proposed||proposed===current){return '';}
        return '<article class="wwb-ai-change" data-ai-key="'+esc(key)+'"><label class="wwb-ai-change-select"><input type="checkbox" '+(checked?'checked':'')+'><span><strong>'+esc(label)+'</strong><small>'+esc(impact)+'</small></span></label><div class="wwb-ai-diff"><div><span>Current</span><p>'+esc(current||'Not set')+'</p></div><div class="is-proposed"><label><span>Recommended — editable</span>'+proposedControl(key,String(proposed))+'</label></div></div></article>';
    }

    function updateSelection(){
        const boxes=Array.from(suggestions.querySelectorAll('input[type="checkbox"]'));
        const checked=boxes.filter(function(box){return box.checked;}).length;
        selectedCount.textContent=checked+' of '+boxes.length+' selected';
        selectAll.checked=boxes.length>0&&checked===boxes.length;
        selectAll.indeterminate=checked>0&&checked<boxes.length;
        applyButton.disabled=checked===0;
        applySaveButton.disabled=checked===0;
    }

    function render(data){
        latest=data;
        snapshot=null;
        undoButton.hidden=true;
        const keys=['seo','aio','geo','aeo'];
        scoreComparison.innerHTML='<div class="wwb-ai-score-heading"><strong>Optimization potential</strong><span>Current → after recommended improvements</span></div><div class="wwb-ai-scores">'+keys.map(function(key){
            return scoreCard(key,Number(data.scores?.[key]||0),Math.max(Number(data.scores?.[key]||0),Number(data.potential_scores?.[key]||0)));
        }).join('')+'</div>';
        let html='';
        Object.keys(fieldMap).forEach(function(key){
            const config=fieldMap[key];
            const current=rawFieldValue(config.selector);
            const proposed=key==='primary_topic'?(data.primary_topic||data.focus_phrase):data[key];
            if(recommendationIsSafe(key,proposed)){html+=improvementCard(key,config.label,current||'Not set',proposed,config.impact,current.trim()==='');}
        });
        const content=postContent();
        if(data.answer_summary&&!hasAnswerBlock(content)){html+=improvementCard('answer_summary','Citation-ready answer','Not present',data.answer_summary,'AEO / GEO',false);}
        (data.faq||[]).forEach(function(item,index){
            if(!hasFaqQuestion(content,item.question)){html+=improvementCard('faq_'+index,'FAQ: '+item.question,'Not present',item.answer,'AEO / Schema',false);}
        });
        suggestions.innerHTML=html||'<div class="wwb-ai-empty">No safe changes were needed. Review the insights below.</div>';
        const blocks=[];
		if(data.evidence_summary){blocks.push('<div class="wwb-ai-strategy-summary"><strong>Evidence-based strategy</strong><p>'+esc(data.evidence_summary)+'</p><span>'+esc(String(data.confidence||0))+'% confidence · '+esc(String(data.search_intent||'unknown'))+' intent</span></div>');}
		if(data.keyword_strategy?.length){blocks.push('<div class="wwb-ai-keyword-strategy"><strong>Keyword strategy</strong><div class="wwb-ai-keyword-grid">'+data.keyword_strategy.map(function(item){return '<article><header><b>'+esc(item.keyword)+'</b><span>'+esc(item.confidence)+'%</span></header><small>'+esc(item.role)+' · '+esc(item.intent)+'</small><p>'+esc(item.rationale)+'</p><em>'+esc(item.evidence)+'</em></article>';}).join('')+'</div></div>');}
		if(data.metadata_strategies?.length){blocks.push('<div class="wwb-ai-metadata-options"><strong>Three metadata approaches</strong><div>'+data.metadata_strategies.map(function(item){return '<article><span>'+esc(item.name)+'</span><b>'+esc(item.title)+'</b><p>'+esc(item.description)+'</p><small>'+esc(item.rationale)+'</small></article>';}).join('')+'</div></div>');}
		if(data.competitor_observations?.length){blocks.push('<div class="wwb-ai-competitors"><strong>Live competitor observations</strong><p class="description">Patterns found through optional web research—not ranking guarantees. Verify every page before acting.</p><ul>'+data.competitor_observations.map(function(item){return '<li><a href="'+esc(item.url)+'" target="_blank" rel="noopener noreferrer">'+esc(item.url)+'</a><span>'+esc(item.pattern)+'</span><b>Opportunity: '+esc(item.gap)+'</b></li>';}).join('')+'</ul></div>');}
        if(data.entities?.length){blocks.push('<div><strong>Entities and topics</strong><p>'+data.entities.map(esc).join(' · ')+'</p></div>');}
        if(data.internal_link_ideas?.length){blocks.push('<div><strong>Internal-link opportunities</strong><ul>'+data.internal_link_ideas.map(function(item){return '<li>'+esc(item)+'</li>';}).join('')+'</ul></div>');}
        if(data.warnings?.length){blocks.push('<div class="wwb-ai-warning"><strong>Review before saving</strong><ul>'+data.warnings.map(function(item){return '<li>'+esc(item)+'</li>';}).join('')+'</ul></div>');}
        insights.innerHTML=blocks.join('');
        results.hidden=false;
        updateSelection();
        results.scrollIntoView({behavior:'smooth',block:'nearest'});
    }

	async function runAnalysis(){
		if(window.wwbSeoSaveState?.isDirty()){
			status.textContent='Save or update the page first so AI can analyze the latest content.';
			return;
		}
		if(window.wp?.data?.select){
            try{
                const editor=wp.data.select('core/editor');
                if(editor.isSavingPost?.()||editor.isAutosavingPost?.()){
                    status.textContent='WordPress is still saving. Wait until saving is complete, then run AI again.';
                    return;
                }
                if(editor.isEditedPostDirty()){
                    status.textContent='Save or update the page first so AI can analyze the latest content.';
                    return;
                }
            }catch(error){}
        }
		status.textContent='Building your optimization package...';
		spinner.classList.add('is-active');
		analyze.disabled=true;
		reanalyze.disabled=true;
		panel.setAttribute('aria-busy','true');
		results.hidden=true;
        const body=new URLSearchParams({action:'wwb_seo_ai_analyze',nonce:wwbSeoLive.aiNonce,post_id:panel.dataset.postId,competitor_research:competitorResearch?.checked?'1':'0'});
        try{
            const response=await fetch(wwbSeoLive.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body});
            const responseText=await response.text();
            let json;
            try{json=JSON.parse(responseText);}catch(error){throw new Error('Unexpected server response (HTTP '+response.status+').');}
            if(!response.ok||!json.success){throw new Error(json?.data?.message||('Request failed (HTTP '+response.status+')'));}
            if(!metadataMatchesSavedAnalysis(json.data)){
                throw new Error('The saved metadata changed while AI was working. Wait for WordPress to finish saving, then run AI again. No fields were changed.');
            }
            render(json.data);
            status.textContent='Optimization package ready. Review the changes below.';
        }catch(error){
            status.textContent=error.message||'AI optimization failed.';
		}finally{
			spinner.classList.remove('is-active');
			analyze.disabled=false;
			reanalyze.disabled=false;
			panel.removeAttribute('aria-busy');
		}
	}

    analyze.addEventListener('click',runAnalysis);
	reanalyze.addEventListener('click',runAnalysis);
	if(wwbSeoLive.autoAnalyze){
		panel.scrollIntoView({behavior:'smooth',block:'start'});
		window.setTimeout(runAnalysis,250);
	}
    suggestions.addEventListener('change',updateSelection);
    selectAll.addEventListener('change',function(){
        suggestions.querySelectorAll('input[type="checkbox"]').forEach(function(box){box.checked=selectAll.checked;});
        updateSelection();
    });

    function wordpressSaveButton(){
        const selectors=['.editor-post-publish-button','.editor-post-publish-button__button','.editor-post-publish-panel__toggle','#publish','#save-post'];
        for(const selector of selectors){const button=document.querySelector(selector);if(button&&!button.disabled){return button;}}
        return null;
    }

    function applyRecommendations(saveAfter){
        if(!latest){return;}
		snapshot={content:postContent(),fields:{}};
		Object.keys(fieldMap).forEach(function(key){snapshot.fields[key]=rawFieldValue(fieldMap[key].selector);});
		let appended='';
		let skipped=0;
		let applied=0;
		suggestions.querySelectorAll('.wwb-ai-change').forEach(function(card){
            if(!card.querySelector('input:checked')){return;}
            const key=card.dataset.aiKey;
            if(fieldMap[key]){
                const analyzed=String(latest.analyzed_meta?.[key]??'').trim();
				const current=rawFieldValue(fieldMap[key].selector).trim();
				const proposal=String(card.querySelector('.wwb-ai-proposed')?.value??'').trim();
				if(current!==analyzed||!recommendationIsSafe(key,proposal)){skipped++;return;}
				setField(fieldMap[key].selector,proposal);
				card.classList.add('is-applied');
				applied++;
			}
			else if(key==='answer_summary'){
				const proposal=String(card.querySelector('.wwb-ai-proposed')?.value??latest.answer_summary).trim();
				if(!proposal||hasAnswerBlock(snapshot.content+appended)){skipped++;return;}
				appended+='\n\n[wwbseo_answer]'+shortcodeText(proposal)+'[/wwbseo_answer]';
				card.classList.add('is-applied');
				applied++;
			}
			else if(key.indexOf('faq_')===0){
				const item=latest.faq[parseInt(key.substring(4),10)];
				if(item){
					const proposal=String(card.querySelector('.wwb-ai-proposed')?.value??item.answer).trim();
					if(!proposal||hasFaqQuestion(snapshot.content+appended,item.question)){skipped++;return;}
					appended+='\n\n[wwbseo_faq question="'+shortcodeText(item.question).replace(/"/g,"'")+'"]'+shortcodeText(proposal)+'[/wwbseo_faq]';
					card.classList.add('is-applied');
					applied++;
				}
			}
		});
		if(appended){setContent(snapshot.content+appended);}
		if(applied===0){
			snapshot=null;
			undoButton.hidden=true;
			status.textContent=skipped?'No fields were changed. '+skipped+' changed or invalid field(s) were protected from overwrite.':'No new changes were available to add.';
			return;
		}
		const changeSource=document.querySelector('[name="wwb_seo_change_source"]');
		if(changeSource){changeSource.value='ai';}
		pendingSave=true;
		undoButton.hidden=false;
		applyButton.textContent=wwbSeoLive.labels.appliedPending;
		status.classList.remove('is-saved');
		status.classList.add('is-pending-save');
		const steps=panel.querySelectorAll('.wwb-ai-progress span');
		steps[1].classList.remove('is-active');
		steps[2].classList.add('is-complete');
		steps[3].classList.add('is-active');
		status.textContent=skipped?wwbSeoLive.labels.aiPending+' '+skipped+' changed or invalid field(s) were protected from overwrite.':wwbSeoLive.labels.aiPending;
		if(window.wwbSeoSaveState){window.wwbSeoSaveState.refresh();}
		if(saveAfter){
			window.setTimeout(function(){
				const saveButton=wordpressSaveButton();
				if(saveButton){status.textContent='Applying the approved package and asking WordPress to save the page…';saveButton.click();}
				else{status.textContent='The recommendations are ready in the editor. Use WordPress Update or Publish to save them.';}
			},100);
		}
	}

    applyButton.addEventListener('click',function(){applyRecommendations(false);});
    applySaveButton.addEventListener('click',function(){applyRecommendations(true);});

    undoButton.addEventListener('click',function(){
        if(!snapshot){return;}
        Object.keys(fieldMap).forEach(function(key){
            setField(fieldMap[key].selector,snapshot.fields[key]);
        });
		setContent(snapshot.content);
		const changeSource=document.querySelector('[name="wwb_seo_change_source"]');
		if(changeSource){changeSource.value='manual';}
		snapshot=null;
		pendingSave=false;
		undoButton.hidden=true;
		applyButton.textContent=originalApplyLabel;
		status.classList.remove('is-pending-save','is-saved');
		panel.querySelectorAll('.wwb-ai-change.is-applied').forEach(function(card){card.classList.remove('is-applied');});
		const steps=panel.querySelectorAll('.wwb-ai-progress span');
		steps[1].classList.add('is-active');
		steps[2].classList.remove('is-complete');
		steps[3].classList.remove('is-active','is-complete');
		status.textContent='The AI changes were undone. Nothing was saved.';
		if(window.wwbSeoSaveState){window.wwbSeoSaveState.refresh();}
	});

	window.addEventListener('wwb:seo-save-state',function(event){
		if(!pendingSave||!event.detail){return;}
		if(event.detail.state==='saving'){
			status.textContent=wwbSeoLive.labels.saving;
			return;
		}
		if(event.detail.state==='error'){
			status.textContent=wwbSeoLive.labels.saveFailedDetail;
			return;
		}
		if(event.detail.state!=='saved'){return;}
		if(!event.detail.confirmed){
			pendingSave=false;
			snapshot=null;
			undoButton.hidden=true;
			applyButton.textContent=originalApplyLabel;
			status.classList.remove('is-pending-save','is-saved');
			status.textContent=wwbSeoLive.labels.allSaved;
			panel.querySelectorAll('.wwb-ai-change.is-applied').forEach(function(card){card.classList.remove('is-applied');});
			return;
		}
		pendingSave=false;
		snapshot=null;
		undoButton.hidden=true;
		applyButton.textContent=originalApplyLabel;
		status.classList.remove('is-pending-save');
		status.classList.add('is-saved');
		status.textContent=wwbSeoLive.labels.aiSaved;
		panel.querySelectorAll('.wwb-ai-change.is-applied').forEach(function(card){card.classList.remove('is-applied');});
		const steps=panel.querySelectorAll('.wwb-ai-progress span');
		steps[2].classList.add('is-complete');
		steps[3].classList.remove('is-active');
		steps[3].classList.add('is-complete');
	});
})();
