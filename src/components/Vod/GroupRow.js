import React, { useRef, useState } from "react"
import styled from 'styled-components';
import RowItem from "./RowItem"
import NextArrow from "./NextArrow"
import {Link} from "react-router-dom"

const Li = styled.li`
color: white;
height: calc(15vw * 1.7 + 1.75rem);
padding-bottom: 1rem;

& > div{
    position:relative;
    height: 100%;
    width: 100%;
}
`

const H3 = styled(Link)`
font-size: 1.75rem;
margin-bottom: .5rem;
font-weight: 500;
line-height: 1.2;
margin-top: 0;
color:white;
text-decoration: underline;
text-decoration-color : transparent;
transition: text-decoration-color 0.5s ease;


&:focus, &:hover{
    color:white;
}
`

const CarouselContainer = styled.div`
    display: flex;
    overflow-x: auto;
    white-space: nowrap;
    padding-bottom: 1rem;
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none;  /* IE 10+ */
    
    &::-webkit-scrollbar {
        display: none;
    }

    cursor: grab;

    &:active {
        cursor: grabbing;
    }
`

const GroupRow = ({category_id, name, style, playlist, isSeries, existingTmdb}) => {
    const sliderRef = useRef(null);
    const [isDown, setIsDown] = useState(false);
    const [startX, setStartX] = useState(0);
    const [scrollLeft, setScrollLeft] = useState(0);

    const handleMouseDown = (e) => {
        setIsDown(true);
        setStartX(e.pageX - sliderRef.current.offsetLeft);
        setScrollLeft(sliderRef.current.scrollLeft);
    };

    const handleMouseLeave = () => {
        setIsDown(false);
    };

    const handleMouseUp = () => {
        setIsDown(false);
    };

    const handleMouseMove = (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - sliderRef.current.offsetLeft;
        const walk = (x - startX) * 2; // scroll-fast
        sliderRef.current.scrollLeft = scrollLeft - walk;
    };

    return (
        playlist.length > 0 && (
        <Li style={style} className="parent">
            <H3 to={`/${isSeries ? "series" : "movie"}/category/${category_id}/`}>{name}</H3>
            <div style={{position: 'relative', marginTop:".5rem"}}>
                <CarouselContainer 
                    ref={sliderRef}
                    onMouseDown={handleMouseDown}
                    onMouseLeave={handleMouseLeave}
                    onMouseUp={handleMouseUp}
                    onMouseMove={handleMouseMove}
                >
                    {playlist.map((x,id)=>
                        (<RowItem id={id} key={"vod"+ (x.stream_id || x.series_id)} name={x.name} stream_icon={x.stream_icon || x.cover} stream_id={x.stream_id || x.series_id} stream_url={x.direct_source} category_id={category_id} container_extension={x.container_extension} last={false} isSeries={isSeries} existingTmdb={x.tmdb}/>)
                    )}
                </CarouselContainer>
                {playlist.length > 5 && (
                    <div onClick={(e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        if(sliderRef.current) {
                            sliderRef.current.scrollBy({ left: 500, behavior: 'smooth' });
                        }
                    }}>
                       <NextArrow onClick={(e) => {
                           e.preventDefault();
                           e.stopPropagation();
                           if(sliderRef.current) {
                                sliderRef.current.scrollBy({ left: 500, behavior: 'smooth' });
                           }
                       }}/>
                    </div>
                )}
            </div>
        </Li>
        )
    )
}

export default GroupRow
