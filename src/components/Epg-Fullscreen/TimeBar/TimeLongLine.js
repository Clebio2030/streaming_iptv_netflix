import React from 'react'
import styled from 'styled-components'
import {useSelector} from "react-redux"

const Line = styled.div`
width: 0.1rem;
    position: absolute;
    top: 0;
    height: 100%;
    background: #064497;
`

const TimeLongLine = () => {
    const timer = useSelector(state => state.timer60);
    const date = timer ? new Date(timer) : new Date();
    const length = (date.getHours()*17) + (date.getMinutes()*0.25);

    return (
        <div>
            <Line style={{left: `calc(${length}rem - 2.1rem)`}}/>
        </div>
    )
}

export default TimeLongLine
