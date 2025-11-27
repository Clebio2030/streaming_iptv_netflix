import React, {useState} from "react"
import styled from 'styled-components'

const Button = styled.button`
height: calc(22.5vw);
max-height: 60vh;

width: 4rem;
flex: 0 0 4rem;

position: absolute;
right: 0;
top: 0;
bottom: 0;

display: flex;
align-items: center;
justify-content: center;

opacity: ${props => props.hover ? "1" : "0.7"};
transition: all 0.3s ease-in-out;
color:white;
z-index: 10;
background: ${props => props.hover ? "linear-gradient(to right, rgba(0,0,0,0), rgba(0,0,0,0.9))" : "linear-gradient(to right, rgba(0,0,0,0), rgba(0,0,0,0.6))"};

cursor: pointer;
border: none;
outline: none;

&:hover, &:focus{
    color:white;
    outline-width: 0;
}
`

const I = styled.i`
font-size: 3vw;
transition: transform 0.2s ease;
transform: ${props => props.hover ? "scale(1.2)" : "scale(1)"};
`


const NextArrow = ({onClick}) => {
    const [isHovered, setIsHovered] = useState(false);

    return (
        <Button 
            className="vod" 
            hover={isHovered ? 1 : 0}
            onMouseEnter={() => setIsHovered(true)}
            onMouseLeave={() => setIsHovered(false)}
            onClick={onClick}
        >
            <I className="fas fa-chevron-right" hover={isHovered ? 1 : 0}></I>
        </Button>
    )
}

export default NextArrow
